<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Services\CashierShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EodController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
    ) {}

    public function eod(): View
    {
        $recap = DailyRecap::with(['openedBy', 'recordedBy', 'verifiedBy'])->whereDate('recap_date', today())->first();
        $hasOpeningBalance = $recap && $recap->opening_bni_balance !== null;

        $systemBalances = DailyRecap::calculateSystemBalancesForDate(today(), $recap);
        $bniBalanceSystem = $systemBalances['system_bni_balance'];
        $cashInSystem = $systemBalances['system_cash_amount'];
        $stampsStock = $systemBalances['system_stamp_count'];
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $hasActiveShift = $this->shiftService->hasActiveShiftToday();
        $pendingEodSummary = $recap?->getPendingEodSummary($systemBalances);

        return view('cashier.eod', compact(
            'recap',
            'hasOpeningBalance',
            'bniBalanceSystem',
            'cashInSystem',
            'stampsStock',
            'stampCostPrice',
            'hasActiveShift',
            'pendingEodSummary'
        ));
    }

    public function storeEod(Request $request): RedirectResponse
    {
        if ($blocked = $this->shiftService->guardActiveShift('actual_bni_balance')) {
            return $blocked->withInput();
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'actual_bni_balance' => 'Laporan EOD hari ini sudah diverifikasi oleh Guru dan terkunci permanen.',
            ]);
        }

        $existingRecap = DailyRecap::whereDate('recap_date', today())->first();
        if ($existingRecap && $existingRecap->is_closed && ! $existingRecap->needs_eod_update && ! $request->boolean('is_revision')) {
            return back()->withErrors([
                'actual_bni_balance' => 'Laporan EOD hari ini sudah dikirim dan belum ada transaksi/perubahan baru. Klik tombol "Revisi Data" jika ingin memperbaiki angka fisik.',
            ]);
        }

        $validated = $request->validate([
            'actual_bni_balance' => ['required', 'numeric', 'min:0'],
            'actual_cash_amount' => ['required', 'numeric', 'min:0'],
            'actual_stamp_count' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'actual_bni_balance.required' => 'Sisa saldo BNI aktual wajib diisi.',
            'actual_bni_balance.numeric' => 'Saldo BNI aktual harus berupa angka.',
            'actual_cash_amount.required' => 'Total uang tunai fisik wajib diisi.',
            'actual_cash_amount.numeric' => 'Total uang tunai fisik harus berupa angka.',
            'actual_stamp_count.required' => 'Sisa materai fisik wajib diisi.',
            'actual_stamp_count.integer' => 'Sisa materai fisik harus berupa bilangan bulat.',
        ]);

        $systemBalances = DailyRecap::calculateSystemBalancesForDate(today());

        $bniActual = (float) $validated['actual_bni_balance'];
        $cashActual = (float) $validated['actual_cash_amount'];
        $stampCount = (int) $validated['actual_stamp_count'];
        $stampPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $stampTotalValue = $stampCount * $stampPrice;
        $grandTotal = $bniActual + $cashActual + $stampTotalValue;

        DailyRecap::updateOrCreate(
            ['recap_date' => today()],
            [
                'bni_balance_remaining' => $bniActual,
                'cash_amount' => $cashActual,
                'stamp_remaining_value' => $stampCount,
                'system_bni_balance' => $systemBalances['system_bni_balance'],
                'system_cash_amount' => $systemBalances['system_cash_amount'],
                'system_stamp_count' => $systemBalances['system_stamp_count'],
                'total' => $grandTotal,
                'notes' => $validated['notes'] ?? null,
                'recorded_by' => auth()->id(),
                'is_closed' => true,
                'needs_eod_update' => false,
                'admin_adjusted_after_eod' => false,
                'pending_eod_changes' => null,
            ]
        );

        return redirect()->route('kasir.eod')->with('success', 'Laporan Rekap Harian (EOD) berhasil dikirim dan tersimpan! Menunggu verifikasi dari Guru Pembimbing.');
    }
}
