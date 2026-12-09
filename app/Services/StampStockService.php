<?php

namespace App\Services;

use App\Models\StampDutyRecord;
use App\Models\Transaction;

/**
 * Service untuk menjaga konsistensi dan rekonsiliasi stok materai terhadap data transaksi.
 */
class StampStockService
{
    /**
     * Rekonsiliasi otomatis data sisa stok materai jika terdapat anomali atau record orphan dari pembatalan transaksi.
     */
    public function reconcileIfNeeded(): void
    {
        $needsRecount = false;

        // 1. Bersihkan record pembatalan cacat dari bug destroyTransaction lama (quantity_purchased = 1, notes null, amount >= 20000)
        $buggyRecords = StampDutyRecord::where('quantity_purchased', 1)
            ->whereNull('notes')
            ->where('amount', '>=', 20000)
            ->get();

        foreach ($buggyRecords as $buggy) {
            $buggy->delete();
            $needsRecount = true;
        }

        // 2. Cek apakah ada record penjualan materai yang transaksinya sudah dihapus dari sistem
        $saleRecords = StampDutyRecord::where('quantity_sold', '>', 0)->get();
        foreach ($saleRecords as $sale) {
            if (preg_match('/Transaksi #(\d+)/', (string) $sale->notes, $matches)) {
                $trxNumber = $matches[1];
                $exists = Transaction::whereDate('transaction_date', $sale->record_date)
                    ->where('transaction_number', $trxNumber)
                    ->exists();
                if (! $exists) {
                    $sale->delete();
                    $needsRecount = true;
                }
            }
        }

        // 3. Jika ada record yang dibersihkan, rekonsiliasi ulang seluruh rantai remaining_stock
        if ($needsRecount) {
            $records = StampDutyRecord::orderBy('id', 'asc')->get();
            $running = 0;
            foreach ($records as $rec) {
                $running = max(0, $running + (int) $rec->quantity_purchased - (int) $rec->quantity_sold);
                if ($rec->remaining_stock !== $running) {
                    $rec->update(['remaining_stock' => $running]);
                }
            }
        }
    }
}
