<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

/**
 * Model transaksi layanan agen BNI / pembayaran sekolah yang dicatat oleh kasir.
 */
class Transaction extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'amount' => 'decimal:2',
            'admin_fee' => 'decimal:2',
            'agent_fee' => 'decimal:2',
            'total_payment' => 'decimal:2',
            'cash_received' => 'decimal:2',
            'change_amount' => 'decimal:2',
            'bni_balance_after' => 'decimal:2',
        ];
    }

    /**
     * Nasabah yang melakukan transaksi ini.
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Kasir yang memproses transaksi ini.
     */
    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    /**
     * Jenis layanan transaksi (Tarik Tunai, Transfer, SPP, Materai, dll.).
     */
    public function transactionType(): BelongsTo
    {
        return $this->belongsTo(TransactionType::class);
    }

    /**
     * Ekstrak dan validasi rentang tanggal filter laporan transaksi.
     *
     * @return array{start_date: ?string, end_date: ?string, period_label: string}
     */
    public static function extractReportDateRange(Request $request): array
    {
        // Terapkan aturan tanggal akhir >= tanggal awal bila keduanya diisi
        $rules = [
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ];

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $rules['end_date'][] = 'after_or_equal:start_date';
        }

        // Ambil tanggal dari query string dan pastikan formatnya valid
        $validated = $request->validate($rules, [
            'start_date.date' => 'Format tanggal awal tidak valid.',
            'end_date.date' => 'Format tanggal akhir tidak valid.',
            'end_date.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        // Susun label periode yang mudah dibaca untuk header tampilan maupun file ekspor
        $startDate = ! empty($validated['start_date']) ? Carbon::parse($validated['start_date'])->toDateString() : null;
        $endDate = ! empty($validated['end_date']) ? Carbon::parse($validated['end_date'])->toDateString() : null;

        if ($startDate !== null && $endDate !== null) {
            $periodLabel = Carbon::parse($startDate)->format('d/m/Y').' - '.Carbon::parse($endDate)->format('d/m/Y');
        } elseif ($startDate !== null) {
            $periodLabel = 'Mulai '.Carbon::parse($startDate)->format('d/m/Y');
        } elseif ($endDate !== null) {
            $periodLabel = 'Sampai '.Carbon::parse($endDate)->format('d/m/Y');
        } else {
            $periodLabel = 'Semua Periode';
        }

        // Kembalikan rentang tanggal terstandar beserta label periode untuk UI/ekspor
        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'period_label' => $periodLabel,
        ];
    }

    /**
     * Ekstrak filter pencarian, jenis transaksi, dan kasir dari request.
     *
     * @return array{transaction_type_id: ?int, cashier_id: ?int, search: string}
     */
    public static function extractReportFilters(Request $request): array
    {
        return [
            'transaction_type_id' => $request->filled('transaction_type_id') ? (int) $request->query('transaction_type_id') : null,
            'cashier_id' => $request->filled('cashier_id') ? (int) $request->query('cashier_id') : null,
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * Scope query terpusat untuk daftar transaksi Admin maupun Kasir.
     *
     * @param  array{transaction_type_id: ?int, cashier_id: ?int, search: string}  $filters
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    public function scopeFilterReport(Builder $query, array $filters, array $dateRange): Builder
    {
        // Terapkan filter tanggal, jenis layanan, kasir, serta pencarian nama/identitas nasabah
        return $query->with(['customer', 'cashier', 'transactionType'])
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('transaction_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('transaction_date', '<=', $dateRange['end_date']))
            ->when($filters['transaction_type_id'] !== null, fn (Builder $q) => $q->where('transaction_type_id', $filters['transaction_type_id']))
            ->when($filters['cashier_id'] !== null, fn (Builder $q) => $q->where('cashier_id', $filters['cashier_id']))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters) {
                $search = $filters['search'];
                $q->where(function (Builder $sub) use ($search) {
                    $sub->whereHas('customer', function (Builder $cq) use ($search) {
                        $cq->where('customer_name', 'like', "%{$search}%")
                            ->orWhere('customer_identifier', 'like', "%{$search}%");
                    });

                    $numericSearch = ltrim($search, '#');
                    if ($numericSearch !== '' && ctype_digit($numericSearch)) {
                        $sub->orWhere('transaction_number', (int) $numericSearch);
                    }
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id');
    }
}
