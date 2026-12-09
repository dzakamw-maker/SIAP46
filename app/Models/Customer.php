<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model data nasabah yang pernah bertransaksi di agen BNI / layanan kasir.
 */
class Customer extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        // Konversi kolom is_default dari integer (0/1) ke boolean PHP
        return [
            'is_default' => 'boolean',
        ];
    }

    /**
     * Jenis layanan transaksi default yang biasa digunakan nasabah.
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * Pengguna (admin/kasir) yang terakhir mengubah data nasabah ini.
     */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'last_edited_by');
    }

    /**
     * Daftar transaksi yang terkait dengan nasabah ini.
     */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
