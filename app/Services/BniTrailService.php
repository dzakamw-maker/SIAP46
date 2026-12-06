<?php

namespace App\Services;

use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Models\Transaction;
use Carbon\Carbon;

class BniTrailService
{
    /**
     * Rekalkulasi berantai bni_balance_after transaksi dan saldo BNI recap pada tanggal tertentu,
     * dengan menyisipkan mutasi modal secara kronologis.
     */
    public function recalculateForDate(Carbon $date, ?float $startingBalance = null): void
    {
        $recap = DailyRecap::whereDate('recap_date', $date)->first();
        if ($startingBalance === null && $recap && $recap->opening_bni_balance !== null) {
            $startingBalance = (float) $recap->opening_bni_balance;
        }

        if ($startingBalance === null) {
            $firstTrackedTx = Transaction::with('transactionType')
                ->whereDate('transaction_date', $date)
                ->whereNotNull('bni_balance_after')
                ->orderBy('created_at')
                ->orderBy('id')
                ->first();

            if ($firstTrackedTx) {
                $firstType = $firstTrackedTx->transactionType;
                if ($firstType?->isMaterai()) {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after;
                } elseif ($firstType?->isTarikTunai()) {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after - (float) $firstTrackedTx->amount;
                } else {
                    $startingBalance = (float) $firstTrackedTx->bni_balance_after + (float) $firstTrackedTx->amount;
                }
            }
        }

        if ($startingBalance === null) {
            return;
        }

        $remainingTxs = Transaction::with('transactionType')
            ->whereDate('transaction_date', $date)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $mutations = BalanceMutation::whereDate('mutation_date', $date)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $events = collect();
        foreach ($remainingTxs as $tx) {
            $events->push([
                'kind' => 'tx',
                'sort_ts' => $tx->created_at?->getTimestamp() ?? 0,
                'sort_order' => 0,
                'id' => $tx->id,
                'model' => $tx,
            ]);
        }

        foreach ($mutations as $mut) {
            $events->push([
                'kind' => 'mut',
                'sort_ts' => $mut->created_at?->getTimestamp() ?? 0,
                'sort_order' => 1,
                'id' => $mut->id,
                'model' => $mut,
            ]);
        }

        $sortedEvents = $events->sort(function (array $a, array $b): int {
            if ($a['sort_ts'] !== $b['sort_ts']) {
                return $a['sort_ts'] <=> $b['sort_ts'];
            }

            if ($a['sort_order'] !== $b['sort_order']) {
                return $a['sort_order'] <=> $b['sort_order'];
            }

            return $a['id'] <=> $b['id'];
        });

        $runningBalance = $startingBalance;
        foreach ($sortedEvents as $event) {
            if ($event['kind'] === 'mut') {
                /** @var BalanceMutation $mut */
                $mut = $event['model'];
                $runningBalance += (float) $mut->bni_delta;

                continue;
            }

            /** @var Transaction $remainingTx */
            $remainingTx = $event['model'];
            if ($remainingTx->bni_balance_after === null && ! ($recap && $recap->opening_bni_balance !== null)) {
                continue;
            }

            $type = $remainingTx->transactionType;
            $txIsMaterai = $type?->isMaterai() ?? false;
            $txIsTarik = $type?->isTarikTunai() ?? false;

            if (! $txIsMaterai) {
                $runningBalance = $txIsTarik
                    ? $runningBalance + (float) $remainingTx->amount
                    : $runningBalance - (float) $remainingTx->amount;
            }

            if ((float) $remainingTx->bni_balance_after !== $runningBalance) {
                $remainingTx->update(['bni_balance_after' => $runningBalance]);
            }
        }

        if ($recap && ! $recap->is_closed) {
            $recap->update(['bni_balance_remaining' => $runningBalance]);
        }
    }
}
