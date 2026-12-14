<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model rekapitulasi harian (EOD) yang menyimpan saldo awal, saldo akhir fisik/sistem, dan status tutup buku.
 */
class DailyRecap extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'recap_date' => 'date',
            'opening_bni_balance' => 'decimal:2',
            'opening_cash_balance' => 'decimal:2',
            'bni_balance_remaining' => 'decimal:2',
            'cash_amount' => 'decimal:2',
            'stamp_remaining_value' => 'decimal:2',
            'system_bni_balance' => 'decimal:2',
            'system_cash_amount' => 'decimal:2',
            'system_stamp_count' => 'integer',
            'total' => 'decimal:2',
            'is_closed' => 'boolean',
            'needs_eod_update' => 'boolean',
            'admin_adjusted_after_eod' => 'boolean',
            'pending_eod_changes' => 'array',
            'opening_verified_at' => 'datetime',
        ];
    }

    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function openingVerifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opening_verified_by');
    }

    public function isOpeningVerified(): bool
    {
        return $this->opening_verified_by !== null;
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * Mengambil data saldo awal loket hari ini (jika sudah ada kasir yang menginput).
     */
    public static function todayOpening(): ?self
    {
        return static::whereDate('recap_date', today())
            ->whereNotNull('opening_bni_balance')
            ->first();
    }

    /**
     * Menentukan apakah loket dan laporan EOD untuk tanggal tertentu sudah terkunci karena diverifikasi guru.
     */
    public static function isLockedForDate(?Carbon $date = null): bool
    {
        $targetDate = $date ?? today();

        return static::whereDate('recap_date', $targetDate)
            ->whereNotNull('verified_by')
            ->exists();
    }

    /**
     * Menandai laporan EOD yang sudah dikirim (belum diverifikasi) agar diperbarui ulang
     * karena ada perubahan transaksi, restock materai, atau mutasi saldo,
     * serta mencatat rincian perubahannya.
     *
     * @param  array{action?: string, title?: string, detail?: string, actor?: string, time?: string}|null  $change
     */
    public static function markNeedsEodUpdateForDate(Carbon $date, ?array $change = null): void
    {
        $recap = static::whereDate('recap_date', $date)
            ->where('is_closed', true)
            ->whereNull('verified_by')
            ->first();

        if (! $recap) {
            return;
        }

        $recap->needs_eod_update = true;

        if ($change !== null) {
            $changes = $recap->pending_eod_changes ?? [];
            $changes[] = array_merge(['time' => now()->format('H:i')], $change);
            $recap->pending_eod_changes = $changes;
        }

        $recap->save();
    }

    /**
     * Mengembalikan ringkasan perubahan yang belum ter-update pada laporan EOD.
     *
     * @param  array{system_bni_balance: float, system_cash_amount: float, system_stamp_count: int}|null  $liveBalances
     * @return array{
     *     changes: array<int, array<string, mixed>>,
     *     deltas: array{
     *         bni: array{label: string, previous: float, current: float, delta: float},
     *         cash: array{label: string, previous: float, current: float, delta: float},
     *         stamp: array{label: string, previous: int, current: int, delta: int}
     *     }
     * }|null
     */
    public function getPendingEodSummary(?array $liveBalances = null): ?array
    {
        // Ringkasan hanya relevan jika EOD sudah ditutup, tertunda update, dan belum diverifikasi guru
        if (! $this->is_closed || ! $this->needs_eod_update || $this->verified_by !== null) {
            return null;
        }

        // Bandingkan snapshot saldo saat EOD dikirim dengan posisi saldo sistem terbaru
        $targetDate = $this->recap_date ? Carbon::parse($this->recap_date) : today();
        $live = $liveBalances ?? static::calculateSystemBalancesForDate($targetDate, $this);

        $prevBni = round((float) ($this->system_bni_balance ?? $live['system_bni_balance']), 2);
        $prevCash = round((float) ($this->system_cash_amount ?? $live['system_cash_amount']), 2);
        $prevStamp = (int) ($this->system_stamp_count ?? $live['system_stamp_count']);

        $currBni = round((float) $live['system_bni_balance'], 2);
        $currCash = round((float) $live['system_cash_amount'], 2);
        $currStamp = (int) $live['system_stamp_count'];

        return [
            'changes' => array_values($this->pending_eod_changes ?? []),
            'deltas' => [
                'bni' => [
                    'label' => 'Saldo BNI Sistem',
                    'previous' => $prevBni,
                    'current' => $currBni,
                    'delta' => round($currBni - $prevBni, 2),
                ],
                'cash' => [
                    'label' => 'Kas Tunai Sistem',
                    'previous' => $prevCash,
                    'current' => $currCash,
                    'delta' => round($currCash - $prevCash, 2),
                ],
                'stamp' => [
                    'label' => 'Stok Materai Sistem',
                    'previous' => $prevStamp,
                    'current' => $currStamp,
                    'delta' => $currStamp - $prevStamp,
                ],
            ],
        ];
    }

    /**
     * Menghitung estimasi saldo BNI, kas fisik, dan sisa materai sistem pada tanggal tertentu.
     *
     * @return array{system_bni_balance: float, system_cash_amount: float, system_stamp_count: int}
     */
    public static function calculateSystemBalancesForDate(Carbon $date, ?self $recap = null): array
    {
        // Ambil modal awal BNI dan kas laci dari rekap tanggal terkait
        $recap ??= static::whereDate('recap_date', $date)->first();
        $openingBni = (float) ($recap?->opening_bni_balance ?? 0);
        $openingCash = (float) ($recap?->opening_cash_balance ?? 0);

        // Ambil semua transaksi pada tanggal target beserta jenis layanannya
        $dayTransactions = Transaction::with('transactionType')
            ->whereDate('transaction_date', $date)
            ->get();

        $txBniNet = 0.0;
        $cashInSystem = $openingCash;

        // Akumulasikan dampak bersih seluruh transaksi pada saldo BNI dan kas fisik
        foreach ($dayTransactions as $tx) {
            $type = $tx->transactionType;
            if ($type?->isTarikTunai()) {
                // Tarik tunai: saldo BNI bertambah, kas laci berkurang pokok + bertambah admin
                $txBniNet += (float) $tx->amount;
                $cashInSystem += ((float) $tx->admin_fee - (float) $tx->amount);
            } else {
                // Layanan setor/transfer/SPP mengurangi saldo BNI (materai tidak menyentuh BNI)
                if (! $type?->isMaterai()) {
                    $txBniNet -= (float) $tx->amount;
                }
                // Seluruh pembayaran nasabah masuk menambah kas laci
                $cashInSystem += (float) $tx->total_payment;
            }
        }

        // Jumlahkan seluruh delta mutasi modal pada tanggal tersebut
        $mutationTotals = BalanceMutation::whereDate('mutation_date', $date)
            ->selectRaw('COALESCE(SUM(bni_delta), 0) as bni_sum, COALESCE(SUM(cash_delta), 0) as cash_sum')
            ->first();

        $mutationBni = (float) ($mutationTotals->bni_sum ?? 0);
        $mutationCash = (float) ($mutationTotals->cash_sum ?? 0);

        // Gunakan modal awal jika ada, atau fallback ke bni_balance_after transaksi terakhir
        if ($recap && $recap->opening_bni_balance !== null) {
            $bniBalanceSystem = $openingBni + $txBniNet + $mutationBni;
        } else {
            $latestBniTx = $dayTransactions->whereNotNull('bni_balance_after')->sortByDesc('id')->first();
            $bniBalanceSystem = ($latestBniTx ? (float) $latestBniTx->bni_balance_after : 0.0) + $mutationBni;
        }

        // Tambahkan dampak bersih mutasi modal ke saldo kas fisik
        $cashInSystem += $mutationCash;

        // Ambil sisa stok materai terakhir hingga tanggal target
        $stampStock = StampDutyRecord::whereDate('record_date', '<=', $date)
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->value('remaining_stock') ?? 0;

        return [
            'system_bni_balance' => round($bniBalanceSystem, 2),
            'system_cash_amount' => round($cashInSystem, 2),
            'system_stamp_count' => (int) $stampStock,
        ];
    }

    /**
     * Mengembalikan posisi ekspektasi sistem serta selisih (aktual - sistem) untuk audit EOD.
     *
     * @return array{
     *     system_bni_balance: float,
     *     system_cash_amount: float,
     *     system_stamp_count: int,
     *     diff_bni: ?float,
     *     diff_cash: ?float,
     *     diff_stamp: ?int,
     *     has_discrepancy: bool
     * }
     */
    public function resolveExpectedAndDiscrepancy(): array
    {
        // Prioritaskan snapshot saldo sistem yang tersimpan saat kasir menutup EOD
        $hasSnapshot = $this->system_bni_balance !== null
            && $this->system_cash_amount !== null
            && $this->system_stamp_count !== null;

        if ($hasSnapshot) {
            $system = [
                'system_bni_balance' => round((float) $this->system_bni_balance, 2),
                'system_cash_amount' => round((float) $this->system_cash_amount, 2),
                'system_stamp_count' => (int) $this->system_stamp_count,
            ];
        } else {
            // Bandingkan snapshot saldo saat EOD dikirim dengan posisi saldo sistem terbaru
            $targetDate = $this->recap_date ? Carbon::parse($this->recap_date) : today();
            $system = static::calculateSystemBalancesForDate($targetDate, $this);
        }

        // Hitung selisih (aktual - sistem) hanya jika EOD sudah ditutup
        $diffBni = ($this->is_closed && $this->bni_balance_remaining !== null)
            ? round((float) $this->bni_balance_remaining - $system['system_bni_balance'], 2)
            : null;
        $diffCash = ($this->is_closed && $this->cash_amount !== null)
            ? round((float) $this->cash_amount - $system['system_cash_amount'], 2)
            : null;
        $diffStamp = ($this->is_closed && $this->stamp_remaining_value !== null)
            ? ((int) $this->stamp_remaining_value - $system['system_stamp_count'])
            : null;

        // Tandai ada selisih (discrepancy) jika perbedaan BNI/kas >= Rp 0,01 atau stok materai berbeda
        $hasDiscrepancy = ($diffBni !== null && abs($diffBni) >= 0.01)
            || ($diffCash !== null && abs($diffCash) >= 0.01)
            || ($diffStamp !== null && $diffStamp !== 0);

        return [
            'system_bni_balance' => $system['system_bni_balance'],
            'system_cash_amount' => $system['system_cash_amount'],
            'system_stamp_count' => $system['system_stamp_count'],
            'diff_bni' => $diffBni,
            'diff_cash' => $diffCash,
            'diff_stamp' => $diffStamp,
            'has_discrepancy' => $hasDiscrepancy,
        ];
    }

    /**
     * Menentukan saran saldo awal BNI dan kas tunai untuk tanggal tertentu
     * berdasarkan rekap hari sebelumnya serta mutasi modal yang terjadi setelahnya.
     *
     * @return array{bni: float, cash: float}
     */
    public static function resolveSuggestedOpeningBalancesForDate(?Carbon $date = null): array
    {
        $targetDate = ($date ?? today())->copy()->startOfDay();
        $previousRecap = static::whereDate('recap_date', '<', $targetDate)
            ->latest('recap_date')
            ->first();

        $baseBni = 0.0;
        $baseCash = 0.0;

        if ($previousRecap) {
            $useActualClosing = $previousRecap->is_closed
                && ! $previousRecap->needs_eod_update
                && ! $previousRecap->admin_adjusted_after_eod;

            if ($useActualClosing) {
                $baseBni = (float) ($previousRecap->bni_balance_remaining ?? 0);
                $baseCash = (float) ($previousRecap->cash_amount ?? 0);
            } else {
                $prevDate = $previousRecap->recap_date
                    ? Carbon::parse($previousRecap->recap_date)
                    : $targetDate->copy()->subDay();
                $systemBalances = static::calculateSystemBalancesForDate($prevDate, $previousRecap);
                $baseBni = (float) $systemBalances['system_bni_balance'];
                $baseCash = (float) $systemBalances['system_cash_amount'];
            }
        }

        $trailingMutations = BalanceMutation::query()
            ->when(
                $previousRecap?->recap_date !== null,
                fn ($q) => $q->whereDate('mutation_date', '>', Carbon::parse($previousRecap->recap_date))
            )
            ->whereDate('mutation_date', '<', $targetDate)
            ->selectRaw('COALESCE(SUM(bni_delta), 0) as bni_sum, COALESCE(SUM(cash_delta), 0) as cash_sum')
            ->first();

        $bni = round($baseBni + (float) ($trailingMutations->bni_sum ?? 0), 2);
        $cash = round($baseCash + (float) ($trailingMutations->cash_sum ?? 0), 2);

        return [
            'bni' => max(0.0, $bni),
            'cash' => max(0.0, $cash),
        ];
    }
}
