<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Services\CashierShiftService;
use App\Services\StampStockService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Controller dashboard kasir untuk menampilkan ringkasan shift, saldo live, dan pembukaan modal awal loket.
 */
class DashboardController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
        private readonly StampStockService $stampStock,
    ) {}

    /**
     * Tampilkan halaman dashboard kasir beserta status shift, saldo berjalan, dan transaksi hari ini.
     */
    public function dashboard(): View
    {
        // Rekonsiliasi stok materai dan pastikan layanan default (Bayar SPP) tersedia
        $this->stampStock->reconcileIfNeeded();
        $this->ensureDefaultTransactionTypesExist();

        // Ambil daftar layanan aktif, sisa stok materai, dan transaksi hari ini
        $types = TransactionType::where('is_active', true)->get();
        $stampsStock = StampDutyRecord::latest('id')->value('remaining_stock') ?? 0;
        $todayTransactions = Transaction::with(['customer', 'transactionType'])
            ->whereDate('transaction_date', today())
            ->latest()
            ->get();

        $openingBalance = DailyRecap::with(['openedBy', 'openingVerifiedBy'])->whereDate('recap_date', today())->first();
        $hasOpeningBalance = $openingBalance && $openingBalance->opening_bni_balance !== null;

        $suggestedOpening = DailyRecap::resolveSuggestedOpeningBalancesForDate(today());
        $suggestedBniBalance = $suggestedOpening['bni'];
        $suggestedCashBalance = $suggestedOpening['cash'];

        // Hitung posisi saldo berjalan (live) dan status kuota/presensi shift kasir
        $todayAttendance = $this->shiftService->todayUserAttendance();
        $hasAttendance = $todayAttendance !== null;
        $hasCheckedOut = $todayAttendance?->hasCheckedOut() ?? false;
        $hasActiveShift = $hasAttendance && ! $hasCheckedOut;
        $isTodayEodVerified = $openingBalance !== null && $openingBalance->verified_by !== null;
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $liveBalances = DailyRecap::calculateSystemBalancesForDate(today(), $openingBalance);
        $liveBniBalance = $hasOpeningBalance ? $liveBalances['system_bni_balance'] : null;
        $liveCashBalance = $hasOpeningBalance ? $liveBalances['system_cash_amount'] : null;
        $pendingEodSummary = $openingBalance?->getPendingEodSummary($liveBalances);
        $todayMutations = BalanceMutation::with('user')
            ->whereDate('mutation_date', today())
            ->latest('id')
            ->get();
        $mutationTypes = BalanceMutation::TYPES;
        $maxDailyCashiers = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
        $activeCashiersCount = StaffAttendance::whereDate('attendance_date', today())
            ->whereNull('checked_out_at')
            ->count();
        $checkoutBlockedByEodReason = $hasActiveShift
            ? $this->shiftService->resolveCheckoutEodBlockReason($openingBalance, $activeCashiersCount)
            : null;

        return view('cashier.dashboard', compact(
            'types',
            'stampsStock',
            'todayTransactions',
            'hasOpeningBalance',
            'openingBalance',
            'suggestedBniBalance',
            'suggestedCashBalance',
            'todayAttendance',
            'hasAttendance',
            'hasCheckedOut',
            'hasActiveShift',
            'isTodayEodVerified',
            'stampSellingPrice',
            'liveBniBalance',
            'liveCashBalance',
            'todayMutations',
            'mutationTypes',
            'maxDailyCashiers',
            'activeCashiersCount',
            'pendingEodSummary',
            'checkoutBlockedByEodReason'
        ));
    }

    /**
     * Simpan modal awal (saldo BNI dan kas fisik) untuk membuka loket kasir hari ini.
     */
    public function storeOpeningBalance(Request $request): RedirectResponse
    {
        // Pastikan kasir punya shift aktif, loket belum dikunci EOD, dan belum pernah dibuka hari ini
        if ($blocked = $this->shiftService->guardActiveShift('opening_bni_balance')) {
            return $blocked;
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'opening_bni_balance' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Saldo awal tidak dapat diubah.',
            ]);
        }

        if (DailyRecap::todayOpening()) {
            return back()->withErrors([
                'opening_bni_balance' => 'Loket hari ini sudah dibuka sebelumnya. Gunakan fitur Catat Mutasi Modal untuk menambah atau memindahkan dana di tengah shift.',
            ])->withInput();
        }

        $validated = $request->validate([
            'opening_bni_balance' => ['required', 'numeric', 'min:0'],
            'opening_cash_balance' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'opening_bni_balance.required' => 'Nominal saldo awal rekening Agen BNI wajib diisi.',
            'opening_bni_balance.numeric' => 'Nominal saldo awal BNI harus berupa angka valid.',
            'opening_bni_balance.min' => 'Nominal saldo awal BNI tidak boleh bernilai negatif.',
            'opening_cash_balance.numeric' => 'Nominal saldo kas fisik harus berupa angka valid.',
            'opening_cash_balance.min' => 'Nominal saldo kas fisik tidak boleh bernilai negatif.',
        ]);

        // Gunakan kas fisik yang diinput manual, atau fallback ke saran saldo akhir hari sebelumnya
        $bniBalance = (float) $validated['opening_bni_balance'];
        $suggestedCashBalance = DailyRecap::resolveSuggestedOpeningBalancesForDate(today())['cash'];
        $cashBalance = array_key_exists('opening_cash_balance', $validated) && $validated['opening_cash_balance'] !== null
            ? (float) $validated['opening_cash_balance']
            : $suggestedCashBalance;

        // Simpan data modal awal ke tabel daily_recaps untuk hari ini
        DailyRecap::updateOrCreate(
            ['recap_date' => today()],
            [
                'opening_bni_balance' => $bniBalance,
                'opening_cash_balance' => $cashBalance,
                'bni_balance_remaining' => $bniBalance,
                'cash_amount' => $cashBalance,
                'opened_by' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return redirect()->route('kasir.dashboard')->with(
            'success',
            'Loket kasir berhasil dibuka! Saldo awal BNI Rp '.number_format($bniBalance, 0, ',', '.').' dan Kas Laci Rp '.number_format($cashBalance, 0, ',', '.').' berhasil disimpan.'
        );
    }

    /**
     * Pastikan jenis transaksi default seperti Bayar SPP tersedia di database.
     */
    private function ensureDefaultTransactionTypesExist(): void
    {
        TransactionType::firstOrCreate(
            ['code' => 'bayar_spp'],
            [
                'name' => 'Bayar SPP',
                'default_admin_fee' => TransactionType::defaultAdminFeeForCode('bayar_spp'),
                'default_agent_fee' => TransactionType::defaultAgentFeeForCode('bayar_spp'),
                'is_active' => true,
            ]
        );
    }
}
