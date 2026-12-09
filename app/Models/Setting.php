<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model penyimpanan konfigurasi sistem berbasis key-value (harga materai, kuota kasir harian, dll.).
 */
class Setting extends Model
{
    protected $guarded = [];

    public const STAMP_SELLING_PRICE = 'stamp_selling_price';

    public const STAMP_COST_PRICE = 'stamp_cost_price';

    public const MAX_DAILY_CASHIERS = 'max_daily_cashiers';

    /**
     * Ambil nilai integer dari pengaturan sistem, atau kembalikan default jika belum tersimpan.
     */
    public static function getInt(string $key, int $default): int
    {
        // Ambil nilai string dari tabel settings berdasarkan key
        $val = static::where('key', $key)->value('value');

        // Kembalikan dalam bentuk integer, atau pakai nilai default jika key belum ada
        return $val !== null ? (int) $val : $default;
    }

    /**
     * Simpan atau perbarui nilai pengaturan sistem berdasarkan key.
     */
    public static function setValue(string $key, string|int|float $value): void
    {
        // Buat baris baru jika key belum ada, atau perbarui nilainya jika sudah ada
        static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value]
        );
    }
}
