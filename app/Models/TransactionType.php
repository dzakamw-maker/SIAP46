<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Model jenis layanan transaksi (Tarik Tunai, Transfer, SPP, Materai, dll.) beserta tarif defaultnya.
 */
class TransactionType extends Model
{
    protected $guarded = [];

    /**
     * Tarif admin default untuk layanan standar.
     */
    public const DEFAULT_ADMIN_FEE = 3000;

    /**
     * Fee default untuk layanan standar.
     */
    public const DEFAULT_AGENT_FEE = 1500;

    /**
     * Pengecualian tarif default berdasarkan kode layanan.
     *
     * @var array<string, array{admin: int, agent: int}>
     */
    public const DEFAULT_FEE_OVERRIDES = [
        'setor_tunai_antar_bank' => ['admin' => 9000, 'agent' => 4500],
        'materai' => ['admin' => 0, 'agent' => 0],
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_admin_fee' => 'decimal:2',
            'default_agent_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Ambil tarif admin default berdasarkan kode layanan.
     */
    public static function defaultAdminFeeForCode(string $code): int
    {
        return self::DEFAULT_FEE_OVERRIDES[strtolower($code)]['admin'] ?? self::DEFAULT_ADMIN_FEE;
    }

    /**
     * Ambil tarif fee agen default berdasarkan kode layanan.
     */
    public static function defaultAgentFeeForCode(string $code): int
    {
        return self::DEFAULT_FEE_OVERRIDES[strtolower($code)]['agent'] ?? self::DEFAULT_AGENT_FEE;
    }

    /**
     * Cek apakah jenis transaksi ini merupakan layanan pembelian materai.
     */
    public function isMaterai(): bool
    {
        // Cek apakah kode atau nama layanan mengandung kata 'materai' / 'mtr'
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return in_array($code, ['materai', 'mtr'], true)
            || str_contains($code, 'materai')
            || str_contains($name, 'materai');
    }

    /**
     * Cek apakah jenis transaksi ini merupakan layanan tarik tunai.
     */
    public function isTarikTunai(): bool
    {
        // Cek apakah kode atau nama layanan mengandung kata 'tarik'
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return str_contains($code, 'tarik') || str_contains($name, 'tarik');
    }

    /**
     * Cek apakah jenis transaksi ini merupakan layanan pembayaran SPP.
     */
    public function isSpp(): bool
    {
        // Cek apakah kode atau nama layanan mengandung kata 'spp'
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return str_contains($code, 'spp') || str_contains($name, 'spp');
    }
}
