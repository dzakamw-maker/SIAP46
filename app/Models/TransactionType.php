<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionType extends Model
{
    protected $guarded = [];

    /**
     * Tarif admin default bawaan berdasarkan kode layanan standar Agen46.
     *
     * @var array<string, int>
     */
    public const DEFAULT_ADMIN_FEES = [
        'setor_tunai_bni' => 2500,
        'setor_tunai_antar_bank' => 6500,
        'tarik_tunai' => 3000,
        'topup_gopay' => 2000,
        'topup_spay' => 2000,
        'topup_dana' => 2000,
        'pulsa_indosat' => 1500,
        'pulsa_tsel' => 1500,
        'pulsa_xl' => 1500,
        'pulsa_3' => 1500,
        'pln_prepaid' => 3000,
        'pln' => 2500,
        'bpjs' => 2500,
        'telkom' => 2500,
        'pdam' => 2500,
        'tagihan_telepon' => 2500,
        'bayar_spp' => 2500,
        'materai' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'default_admin_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public static function defaultFeeForCode(string $code): int
    {
        return self::DEFAULT_ADMIN_FEES[strtolower($code)] ?? 0;
    }

    public function isMaterai(): bool
    {
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return in_array($code, ['materai', 'mtr'], true)
            || str_contains($code, 'materai')
            || str_contains($name, 'materai');
    }

    public function isTarikTunai(): bool
    {
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return str_contains($code, 'tarik') || str_contains($name, 'tarik');
    }

    public function isSpp(): bool
    {
        $code = strtolower((string) $this->code);
        $name = strtolower((string) $this->name);

        return str_contains($code, 'spp') || str_contains($name, 'spp');
    }
}
