<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Service untuk menyusun ringkasan laporan keuangan, rincian per layanan, dan tren harian.
 */
class FinanceReportService
{
    /**
     * Ringkasan pendapatan jasa, penjualan materai, dan estimasi laba bersih dalam suatu periode.
     *
     * @return array{
     *     total_transactions: int,
     *     total_amount: float,
     *     total_admin_fee: float,
     *     total_agent_fee: float,
     *     total_payment: float,
     *     materai_transactions: int,
     *     materai_qty_sold: int,
     *     materai_revenue: float,
     *     materai_unit_cost: float,
     *     materai_cogs: float,
     *     materai_profit: float,
     *     net_profit: float,
     *     restock_qty: int,
     *     restock_cost: float
     * }
     */
    public function summarizePeriod(?string $startDate, ?string $endDate): array
    {
        // Ambil transaksi dan catatan stok materai pada rentang tanggal terpilih
        $transactions = $this->periodTransactions($startDate, $endDate);
        $stampSales = $this->periodStampRecords($startDate, $endDate, 'sale');
        $stampRestocks = $this->periodStampRecords($startDate, $endDate, 'restock');

        // Jumlahkan total nominal, biaya admin, fee agen, dan total pembayaran
        $totalTransactions = $transactions->count();
        $totalAmount = round((float) $transactions->sum('amount'), 2);
        $totalAdminFee = round((float) $transactions->sum('admin_fee'), 2);
        $totalAgentFee = round((float) $transactions->sum('agent_fee'), 2);
        $totalPayment = round((float) $transactions->sum('total_payment'), 2);

        $materaiTransactions = $transactions->filter(
            fn (Transaction $tx): bool => $tx->transactionType?->isMaterai() ?? false
        );

        $stampSellingPrice = max(1, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $stampCostPrice = (float) Setting::getInt(Setting::STAMP_COST_PRICE, 10000);

        // Hitung kuantitas terjual & omzet materai dari log stok, atau estimasikan dari nominal transaksi
        if ($stampSales->isNotEmpty()) {
            $materaiQtySold = (int) $stampSales->sum('quantity_sold');
            $materaiRevenue = round((float) $stampSales->sum('amount'), 2);
        } else {
            $materaiRevenue = round((float) $materaiTransactions->sum('amount'), 2);
            $materaiQtySold = $materaiRevenue > 0 ? (int) round($materaiRevenue / $stampSellingPrice) : 0;
        }

        // Laba bersih = total fee agen layanan + margin penjualan materai (omzet - HPP)
        $materaiCogs = round($materaiQtySold * $stampCostPrice, 2);
        $materaiProfit = round($materaiRevenue - $materaiCogs, 2);
        $netProfit = round($totalAgentFee + $materaiProfit, 2);

        // Kembalikan seluruh metrik ringkasan periode dalam satu array terstruktur
        return [
            'total_transactions' => $totalTransactions,
            'total_amount' => $totalAmount,
            'total_admin_fee' => $totalAdminFee,
            'total_agent_fee' => $totalAgentFee,
            'total_payment' => $totalPayment,
            'materai_transactions' => $materaiTransactions->count(),
            'materai_qty_sold' => $materaiQtySold,
            'materai_revenue' => $materaiRevenue,
            'materai_unit_cost' => $stampCostPrice,
            'materai_cogs' => $materaiCogs,
            'materai_profit' => $materaiProfit,
            'net_profit' => $netProfit,
            'restock_qty' => (int) $stampRestocks->sum('quantity_purchased'),
            'restock_cost' => round((float) $stampRestocks->sum('amount'), 2),
        ];
    }

    /**
     * Rekap volume transaksi, nominal, fee admin, dan profit dikelompokkan per layanan.
     *
     * @return Collection<int, array{
     *     transaction_type_id: ?int,
     *     name: string,
     *     code: string,
     *     is_materai: bool,
     *     transactions_count: int,
     *     total_amount: float,
     *     total_admin_fee: float,
     *     total_agent_fee: float,
     *     total_payment: float,
     *     profit: float,
     *     share_pct: float
     * }>
     */
    public function serviceBreakdown(?string $startDate, ?string $endDate): Collection
    {
        // Ambil transaksi dan catatan stok materai pada rentang tanggal terpilih
        $transactions = $this->periodTransactions($startDate, $endDate);
        if ($transactions->isEmpty()) {
            return collect();
        }

        $stampSales = $this->periodStampRecords($startDate, $endDate, 'sale');
        $stampSellingPrice = max(1, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $stampCostPrice = (float) Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $totalTransactions = max(1, $transactions->count());

        $grouped = $transactions->groupBy(fn (Transaction $tx): string => (string) ($tx->transaction_type_id ?? 0));
        $materaiGroupsCount = $grouped->filter(
            fn (Collection $items): bool => $items->first()?->transactionType?->isMaterai() ?? false
        )->count();

        return $grouped
            ->map(function (Collection $items) use (
                $totalTransactions,
                $materaiGroupsCount,
                $stampSales,
                $stampSellingPrice,
                $stampCostPrice
            ): array {
                /** @var Transaction $first */
                $first = $items->first();
                $type = $first->transactionType;
                $isMaterai = $type?->isMaterai() ?? false;
                $txCount = $items->count();
                $amountSum = round((float) $items->sum('amount'), 2);
                $adminFeeSum = round((float) $items->sum('admin_fee'), 2);
                $agentFeeSum = round((float) $items->sum('agent_fee'), 2);
                $paymentSum = round((float) $items->sum('total_payment'), 2);

                if ($isMaterai) {
                    $qtySold = ($materaiGroupsCount === 1 && $stampSales->isNotEmpty())
                        ? (int) $stampSales->sum('quantity_sold')
                        : (int) round($amountSum / $stampSellingPrice);
                    $profit = round($agentFeeSum + ($amountSum - ($qtySold * $stampCostPrice)), 2);
                } else {
                    $profit = $agentFeeSum;
                }

                return [
                    'transaction_type_id' => $type?->id,
                    'name' => $type?->name ?? 'Layanan Lainnya',
                    'code' => $type?->code ?? '-',
                    'is_materai' => $isMaterai,
                    'transactions_count' => $txCount,
                    'total_amount' => $amountSum,
                    'total_admin_fee' => $adminFeeSum,
                    'total_agent_fee' => $agentFeeSum,
                    'total_payment' => $paymentSum,
                    'profit' => $profit,
                    'share_pct' => round(($txCount / $totalTransactions) * 100, 1),
                ];
            })
            ->sort(function (array $a, array $b): int {
                if ($a['transactions_count'] !== $b['transactions_count']) {
                    return $b['transactions_count'] <=> $a['transactions_count'];
                }

                return $b['profit'] <=> $a['profit'];
            })
            ->values();
    }

    /**
     * Daftar layanan teratas dalam periode tertentu.
     *
     * @return Collection<int, array{
     *     transaction_type_id: ?int,
     *     name: string,
     *     code: string,
     *     is_materai: bool,
     *     transactions_count: int,
     *     total_amount: float,
     *     total_admin_fee: float,
     *     total_agent_fee: float,
     *     total_payment: float,
     *     profit: float,
     *     share_pct: float
     * }>
     */
    public function topServices(?string $startDate, ?string $endDate, int $limit = 5): Collection
    {
        return $this->serviceBreakdown($startDate, $endDate)->take($limit)->values();
    }

    /**
     * Tren harian volume transaksi dan laba bersih untuk grafik dasbor.
     *
     * @return array<int, array{
     *     date: string,
     *     label: string,
     *     transactions_count: int,
     *     total_amount: float,
     *     admin_fee: float,
     *     agent_fee: float,
     *     materai_profit: float,
     *     net_profit: float
     * }>
     */
    public function dailyTrend(int $days = 14, ?Carbon $endDate = null): array
    {
        $end = ($endDate ?? today())->copy()->startOfDay();
        $start = $end->copy()->subDays(max(0, $days - 1));

        $startStr = $start->toDateString();
        $endStr = $end->toDateString();

        $transactionsByDate = $this->periodTransactions($startStr, $endStr)
            ->groupBy(fn (Transaction $tx): string => $tx->transaction_date?->toDateString() ?? '');

        $stampSalesByDate = $this->periodStampRecords($startStr, $endStr, 'sale')
            ->groupBy(fn (StampDutyRecord $rec): string => $rec->record_date?->toDateString() ?? '');

        $stampSellingPrice = max(1, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
        $stampCostPrice = (float) Setting::getInt(Setting::STAMP_COST_PRICE, 10000);

        $trend = [];
        for ($cursor = $start->copy(); $cursor->lte($end); $cursor->addDay()) {
            $dateKey = $cursor->toDateString();
            /** @var Collection<int, Transaction> $dayTxs */
            $dayTxs = $transactionsByDate->get($dateKey, collect());
            /** @var Collection<int, StampDutyRecord> $dayStampSales */
            $dayStampSales = $stampSalesByDate->get($dateKey, collect());

            $adminFee = round((float) $dayTxs->sum('admin_fee'), 2);
            $agentFee = round((float) $dayTxs->sum('agent_fee'), 2);
            if ($dayStampSales->isNotEmpty()) {
                $qtySold = (int) $dayStampSales->sum('quantity_sold');
                $materaiRevenue = (float) $dayStampSales->sum('amount');
            } else {
                $materaiRevenue = (float) $dayTxs
                    ->filter(fn (Transaction $tx): bool => $tx->transactionType?->isMaterai() ?? false)
                    ->sum('amount');
                $qtySold = $materaiRevenue > 0 ? (int) round($materaiRevenue / $stampSellingPrice) : 0;
            }

            $materaiProfit = round($materaiRevenue - ($qtySold * $stampCostPrice), 2);

            $trend[] = [
                'date' => $dateKey,
                'label' => $cursor->format('d/m'),
                'transactions_count' => $dayTxs->count(),
                'total_amount' => round((float) $dayTxs->sum('amount'), 2),
                'admin_fee' => $adminFee,
                'agent_fee' => $agentFee,
                'materai_profit' => $materaiProfit,
                'net_profit' => round($agentFee + $materaiProfit, 2),
            ];
        }

        return $trend;
    }

    /**
     * @return Collection<int, Transaction>
     */
    private function periodTransactions(?string $startDate, ?string $endDate): Collection
    {
        return Transaction::with('transactionType')
            ->when($startDate !== null, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $startDate))
            ->when($endDate !== null, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $endDate))
            ->get();
    }

    /**
     * @return Collection<int, StampDutyRecord>
     */
    private function periodStampRecords(?string $startDate, ?string $endDate, string $movement): Collection
    {
        return StampDutyRecord::query()
            ->when($startDate !== null, fn (Builder $q) => $q->whereDate('record_date', '>=', $startDate))
            ->when($endDate !== null, fn (Builder $q) => $q->whereDate('record_date', '<=', $endDate))
            ->when($movement === 'sale', fn (Builder $q) => $q->where('quantity_sold', '>', 0))
            ->when($movement === 'restock', fn (Builder $q) => $q->where('quantity_purchased', '>', 0))
            ->get();
    }
}
