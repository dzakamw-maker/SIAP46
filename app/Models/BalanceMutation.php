<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class BalanceMutation extends Model
{
    public const TYPE_TOPUP_BNI = 'topup_bni';

    public const TYPE_DEPOSIT_CASH_TO_BNI = 'deposit_cash_to_bni';

    public const TYPE_WITHDRAW_BNI_TO_CASH = 'withdraw_bni_to_cash';

    public const TYPE_ADD_CASH = 'add_cash';

    public const TYPE_WITHDRAW_CASH = 'withdraw_cash';

    /**
     * Definisi seragam tipe mutasi modal beserta arah perubahan saldo BNI dan kas fisik.
     *
     * @var array<string, array{label: string, description: string, bni_sign: int, cash_sign: int}>
     */
    public const TYPES = [
        self::TYPE_TOPUP_BNI => [
            'label' => 'Top-Up Modal Saldo BNI',
            'description' => 'Penambahan saldo rekening Agen BNI dari sekolah / bendahara (+BNI).',
            'bni_sign' => 1,
            'cash_sign' => 0,
        ],
        self::TYPE_DEPOSIT_CASH_TO_BNI => [
            'label' => 'Setor Kas Laci ke Rekening BNI',
            'description' => 'Memindahkan uang tunai dari laci kasir ke rekening Agen BNI (+BNI, -Kas).',
            'bni_sign' => 1,
            'cash_sign' => -1,
        ],
        self::TYPE_WITHDRAW_BNI_TO_CASH => [
            'label' => 'Tarik Saldo BNI ke Kas Laci',
            'description' => 'Memindahkan saldo dari rekening Agen BNI menjadi uang tunai di laci kasir (-BNI, +Kas).',
            'bni_sign' => -1,
            'cash_sign' => 1,
        ],
        self::TYPE_ADD_CASH => [
            'label' => 'Tambah Kas Tunai Laci',
            'description' => 'Menambah modal uang pecahan / kembalian tunai di laci kasir (+Kas).',
            'bni_sign' => 0,
            'cash_sign' => 1,
        ],
        self::TYPE_WITHDRAW_CASH => [
            'label' => 'Ambil / Setor Kas ke Bendahara',
            'description' => 'Mengeluarkan uang tunai dari laci kasir untuk disetor ke bendahara/guru (-Kas).',
            'bni_sign' => 0,
            'cash_sign' => -1,
        ],
    ];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mutation_date' => 'date',
            'amount' => 'decimal:2',
            'bni_delta' => 'decimal:2',
            'cash_delta' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hitung perubahan saldo BNI dan kas laci berdasarkan tipe mutasi dan nominal.
     *
     * @return array{bni_delta: float, cash_delta: float}
     */
    public static function deltasFor(string $type, float $amount): array
    {
        if (! isset(self::TYPES[$type])) {
            throw new InvalidArgumentException("Tipe mutasi '{$type}' tidak dikenali.");
        }

        $spec = self::TYPES[$type];

        return [
            'bni_delta' => round($amount * $spec['bni_sign'], 2),
            'cash_delta' => round($amount * $spec['cash_sign'], 2),
        ];
    }

    /**
     * Pastikan sisa saldo BNI dan kas tunai laci mencukupi sebelum mencatat mutasi pengurangan.
     *
     * @param  array{bni_delta: float, cash_delta: float}  $deltas
     *
     * @throws ValidationException
     */
    public static function ensureSufficientBalances(CarbonInterface $date, array $deltas, ?DailyRecap $lockedRecap = null): void
    {
        if ($deltas['bni_delta'] >= 0 && $deltas['cash_delta'] >= 0) {
            return;
        }

        $balances = DailyRecap::calculateSystemBalancesForDate($date, $lockedRecap);
        $currentBniBalance = (float) $balances['system_bni_balance'];
        $currentCashAmount = (float) $balances['system_cash_amount'];

        if ($deltas['bni_delta'] < 0 && ($currentBniBalance + $deltas['bni_delta']) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal penarikan melebihi sisa saldo BNI saat ini (Rp '.number_format($currentBniBalance, 0, ',', '.').').',
            ]);
        }

        if ($deltas['cash_delta'] < 0 && ($currentCashAmount + $deltas['cash_delta']) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal melebihi sisa kas tunai laci saat ini (Rp '.number_format($currentCashAmount, 0, ',', '.').').',
            ]);
        }
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }

    /**
     * Ringkasan teks dampak saldo (contoh: "+BNI, -Kas") untuk ditampilkan di opsi dropdown.
     */
    public static function impactTag(string $type): string
    {
        $spec = self::TYPES[$type] ?? null;
        if (! $spec) {
            return '';
        }

        $parts = [];
        if ($spec['bni_sign'] !== 0) {
            $parts[] = ($spec['bni_sign'] > 0 ? '+' : '-').'BNI';
        }
        if ($spec['cash_sign'] !== 0) {
            $parts[] = ($spec['cash_sign'] > 0 ? '+' : '-').'Kas';
        }

        return implode(', ', $parts);
    }

    /**
     * Tentukan apakah jenis mutasi mewajibkan catatan (mutasi yang hanya mengubah satu saldo).
     */
    public static function requiresNotes(string $type): bool
    {
        $spec = self::TYPES[$type] ?? null;
        if (! $spec) {
            return false;
        }

        return (abs($spec['bni_sign']) + abs($spec['cash_sign'])) === 1;
    }
}
