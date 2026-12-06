<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Services\CashierShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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

        $validated = $request->validate([
            'type' => ['required', 'string', Rule::in(array_keys(BalanceMutation::TYPES))],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => [
                Rule::requiredIf(fn (): bool => BalanceMutation::requiresNotes((string) $request->input('type'))),
                'nullable',
                'string',
                'max:255',
            ],
        ], [
            'type.required' => 'Jenis mutasi modal wajib dipilih.',
            'type.in' => 'Jenis mutasi modal tidak valid.',
            'amount.required' => 'Nominal mutasi wajib diisi.',
            'amount.numeric' => 'Nominal mutasi harus berupa angka.',
            'amount.min' => 'Nominal mutasi minimal Rp 1.000.',
            'notes.required' => 'Catatan wajib diisi untuk jenis mutasi ini.',
        ]);

        $amount = (float) $validated['amount'];
        $deltas = BalanceMutation::deltasFor($validated['type'], $amount);

        DB::transaction(function () use ($validated, $amount, $deltas): void {
            $lockedRecap = DailyRecap::whereDate('recap_date', today())
                ->lockForUpdate()
                ->first();

            BalanceMutation::ensureSufficientBalances(today(), $deltas, $lockedRecap);

            BalanceMutation::create([
                'mutation_date' => today(),
                'type' => $validated['type'],
                'amount' => $amount,
                'bni_delta' => $deltas['bni_delta'],
                'cash_delta' => $deltas['cash_delta'],
                'user_id' => auth()->id(),
                'notes' => $validated['notes'] ?? null,
            ]);

            if ($lockedRecap && ! $lockedRecap->is_closed && abs($deltas['bni_delta']) > 0) {
                $updatedBalances = DailyRecap::calculateSystemBalancesForDate(today(), $lockedRecap);
                $lockedRecap->update([
                    'bni_balance_remaining' => $updatedBalances['system_bni_balance'],
                ]);
            }
        });

        $label = BalanceMutation::TYPES[$validated['type']]['label'];

        DailyRecap::markNeedsEodUpdateForDate(today(), [
            'action' => 'mutation_created',
            'title' => 'Mutasi: '.$label,
            'detail' => 'Rp '.number_format($amount, 0, ',', '.').(! empty($validated['notes']) ? ' • '.$validated['notes'] : ''),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Kasir',
        ]);

        return redirect()->route('kasir.dashboard')
            ->with('success', $label.' sebesar Rp '.number_format($amount, 0, ',', '.').' berhasil dicatat.');
    }
}
