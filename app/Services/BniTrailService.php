<?php

namespace App\Services;

use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Models\Transaction;
use Carbon\Carbon;

class BniTrailService
{
    /**
     * Menentukan saldo awal BNI pada tanggal tertentu dari DailyRecap atau transaksi tracked pertama.
     */
    public function resolveStartingBalanceForDate(Carbon $date, ?DailyRecap $recap = null): ?float
    {
        $recap ??= DailyRecap::whereDate('recap_date', $date)->first();
        if ($recap && $recap->opening_bni_balance !== null) {
            return (float) $recap->opening_bni_balance;
        }

        $firstTrackedTx = Transaction::with('transactionType')
            ->whereDate('transaction_date', $date)
            ->whereNotNull('bni_balance_after')
            ->orderBy('created_at')
            ->orderBy('id')
            ->first();

        if (! $firstTrackedTx) {
            return null;
        }

        $firstType = $firstTrackedTx->transactionType;
        if ($firstType?->isMaterai()) {
            return (float) $firstTrackedTx->bni_balance_after;
        }

        if ($firstType?->isTarikTunai()) {
            return (float) $firstTrackedTx->bni_balance_after - (float) $firstTrackedTx->amount;
        }

        return (float) $firstTrackedTx->bni_balance_after + (float) $firstTrackedTx->amount;
    }

    /**
     * Rekalkulasi berantai bni_balance_after transaksi dan saldo BNI recap pada tanggal tertentu,
     * dengan menyisipkan mutasi modal secara kronologis.
     */
    public function recalculateForDate(Carbon $date, ?float $startingBalance = null): void
    {
        $recap = DailyRecap::whereDate('recap_date', $date)->first();
        $startingBalance ??= $this->resolveStartingBalanceForDate($date, $recap);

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
