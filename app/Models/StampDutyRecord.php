<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model pencatatan mutasi stok dan transaksi materai (pembelian maupun penjualan).
 */
class StampDutyRecord extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        // Pastikan tanggal, kuantitas stok, dan nominal terformat dengan tipe data yang tepat
        return [
            'record_date' => 'date',
            'quantity_sold' => 'integer',
            'quantity_purchased' => 'integer',
            'remaining_stock' => 'integer',
            'amount' => 'decimal:2',
        ];
    }

    /**
     * Kasir atau admin yang mencatat mutasi materai ini.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}
