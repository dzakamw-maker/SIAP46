<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Model mutasi modal untuk mencatat perpindahan atau penambahan/penarikan saldo BNI dan kas fisik.
 */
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
        // Lewati kalkulasi jika mutasi hanya menambah saldo (tidak ada pengurangan)
        if ($deltas['bni_delta'] >= 0 && $deltas['cash_delta'] >= 0) {
            return;
        }

        // Hitung posisi saldo BNI dan kas sistem terkini sebagai batas maksimal penarikan
        $balances = DailyRecap::calculateSystemBalancesForDate($date, $lockedRecap);
        $currentBniBalance = (float) $balances['system_bni_balance'];
        $currentCashAmount = (float) $balances['system_cash_amount'];

        // Tolak jika penarikan saldo BNI melebihi sisa saldo BNI sistem saat ini
        if ($deltas['bni_delta'] < 0 && ($currentBniBalance + $deltas['bni_delta']) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal penarikan melebihi sisa saldo BNI saat ini (Rp '.number_format($currentBniBalance, 0, ',', '.').').',
            ]);
        }

        // Tolak jika penarikan kas tunai melebihi sisa kas laci sistem saat ini
        if ($deltas['cash_delta'] < 0 && ($currentCashAmount + $deltas['cash_delta']) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal melebihi sisa kas tunai laci saat ini (Rp '.number_format($currentCashAmount, 0, ',', '.').').',
            ]);
        }
    }

    /**
     * Validasi input form pencatatan mutasi modal (Kasir maupun Admin).
     *
     * @return array<string, mixed>
     */
    public static function validateRequest(Request $request, bool $requireDate = false): array
    {
        $rules = [
            'type' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
            'amount' => ['required', 'numeric', 'min:1000'],
            'notes' => [
                Rule::requiredIf(fn (): bool => self::requiresNotes((string) $request->input('type'))),
                'nullable',
                'string',
                'max:255',
            ],
        ];

        if ($requireDate) {
            $rules['mutation_date'] = ['required', 'date'];
        }

        return $request->validate($rules, [
            'mutation_date.required' => 'Tanggal mutasi wajib diisi.',
            'mutation_date.date' => 'Format tanggal mutasi tidak valid.',
            'type.required' => 'Jenis mutasi modal wajib dipilih.',
            'type.in' => 'Jenis mutasi modal tidak valid.',
            'amount.required' => 'Nominal mutasi wajib diisi.',
            'amount.numeric' => 'Nominal mutasi harus berupa angka.',
            'amount.min' => 'Nominal mutasi minimal Rp 1.000.',
            'notes.required' => 'Catatan wajib diisi untuk jenis mutasi ini.',
        ]);
    }

    /**
     * Catat mutasi modal secara atomik beserta pengecekan kecukupan saldo dan penandaan EOD.
     *
     * @param  ?Closure(?DailyRecap, array{bni_delta: float, cash_delta: float}): void  $afterCreate
     */
    public static function record(
        CarbonInterface $date,
        string $type,
        float $amount,
        ?string $notes,
        string $actorFallback,
        ?Closure $afterCreate = null,
    ): string {
        // Hitung arah perubahan saldo (+/-) lalu simpan mutasi secara atomik
        $deltas = self::deltasFor($type, $amount);

        DB::transaction(function () use ($date, $type, $amount, $notes, $deltas, $afterCreate): void {
            // Kunci rekap hari terkait agar pengecekan saldo tidak balapan antar permintaan
            $lockedRecap = DailyRecap::whereDate('recap_date', $date)
                ->lockForUpdate()
                ->first();

            self::ensureSufficientBalances($date, $deltas, $lockedRecap);

            // Jika saldo cukup, simpan catatan mutasi modal baru ke database
            self::create([
                'mutation_date' => $date->toDateString(),
                'type' => $type,
                'amount' => $amount,
                'bni_delta' => $deltas['bni_delta'],
                'cash_delta' => $deltas['cash_delta'],
                'user_id' => auth()->id(),
                'notes' => $notes,
            ]);

            // Jalankan callback tambahan (mis. update saldo berjalan atau rekalkulasi EOD) jika disediakan
            if ($afterCreate !== null) {
                $afterCreate($lockedRecap, $deltas);
            }
        });

        // Tandai EOD hari tersebut perlu diperbarui karena ada mutasi baru
        $label = self::TYPES[$type]['label'];

        DailyRecap::markNeedsEodUpdateForDate($date, [
            'action' => 'mutation_created',
            'title' => 'Mutasi: '.$label,
            'detail' => 'Rp '.number_format($amount, 0, ',', '.').(! empty($notes) ? ' • '.$notes : ''),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? $actorFallback,
        ]);

        return $label;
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

        // Susun tag dampak singkat (contoh: "+BNI, -Kas") berdasarkan arah delta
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
