<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Services\CashierShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller pencatatan mutasi modal (top-up BNI, setor kas ke BNI, tarik BNI ke kas) oleh kasir.
 */
class MutationController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
    ) {}

    /**
     * Validasi shift dan status loket lalu simpan mutasi modal beserta pembaruan saldo BNI berjalan.
     */
    public function storeMutation(Request $request): RedirectResponse
    {
        // Pastikan shift aktif, loket belum dikunci EOD, dan saldo awal hari ini sudah dibuka
        if ($blocked = $this->shiftService->guardActiveShift('amount')) {
            return $blocked->withInput();
        }

        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'amount' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Mutasi modal baru tidak dapat dicatat.',
            ])->withInput();
        }

        $todayRecap = DailyRecap::todayOpening();
        if (! $todayRecap) {
            return back()->withErrors([
                'amount' => 'Loket hari ini belum dibuka! Harap input saldo awal terlebih dahulu sebelum mencatat mutasi modal.',
            ])->withInput();
        }

        // Validasi dan catat mutasi modal secara atomik melalui helper model BalanceMutation
        $validated = BalanceMutation::validateRequest($request);
        $amount = (float) $validated['amount'];

        $label = BalanceMutation::record(
            today(),
            $validated['type'],
            $amount,
            $validated['notes'] ?? null,
            'Kasir',
            // Jika EOD hari ini belum ditutup, sinkronkan sisa saldo BNI berjalan di rekap harian
            function (?DailyRecap $lockedRecap, array $deltas): void {
                if ($lockedRecap && ! $lockedRecap->is_closed && abs($deltas['bni_delta']) > 0) {
                    $updatedBalances = DailyRecap::calculateSystemBalancesForDate(today(), $lockedRecap);
                    $lockedRecap->update([
                        'bni_balance_remaining' => $updatedBalances['system_bni_balance'],
                    ]);
                }
            }
        );

        // Kembali ke dashboard kasir dengan pesan sukses berisi jenis mutasi & nominal
        return redirect()->route('kasir.dashboard')
            ->with('success', $label.' sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat.');
    }
}
