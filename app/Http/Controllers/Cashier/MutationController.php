<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Services\CashierShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class MutationController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
    ) {}

    public function storeMutation(Request $request): RedirectResponse
    {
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

        $validated = BalanceMutation::validateRequest($request);
        $amount = (float) $validated['amount'];

        $label = BalanceMutation::record(
            today(),
            $validated['type'],
            $amount,
            $validated['notes'] ?? null,
            'Kasir',
            function (?DailyRecap $lockedRecap, array $deltas): void {
                if ($lockedRecap && ! $lockedRecap->is_closed && abs($deltas['bni_delta']) > 0) {
                    $updatedBalances = DailyRecap::calculateSystemBalancesForDate(today(), $lockedRecap);
                    $lockedRecap->update([
                        'bni_balance_remaining' => $updatedBalances['system_bni_balance'],
                    ]);
                }
            }
        );

        return redirect()->route('kasir.dashboard')
            ->with('success', $label.' sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat.');
    }
}
