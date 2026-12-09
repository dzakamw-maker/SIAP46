<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk memantau mutasi stok materai, ekspor laporan, dan mengatur harga jual/modal materai.
 */
class StampController extends Controller
{
    /**
     * Tampilkan riwayat pergerakan stok materai atau layani data tabel AJAX.
     */
    public function stamps(Request $request): View|JsonResponse
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $movementType = $this->extractStampMovementType($request);

        $baseQuery = $this->buildStampsQuery($movementType, $dateRange);

        if ($request->ajax()) {
            return DataTables::eloquent($baseQuery)
                ->addColumn('formatted_date', static fn (StampDutyRecord $rec): string => $rec->record_date?->format('d/m/Y') ?? '-')
                ->addColumn('movement_badge', static function (StampDutyRecord $rec): string {
                    if ((int) $rec->quantity_purchased > 0) {
                        return '<span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">Restock Masuk</span>';
                    }
                    if ((int) $rec->quantity_sold > 0) {
                        return '<span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-orange-100 text-orange-800 dark:bg-orange-500/15 dark:text-orange-300">Penjualan</span>';
                    }

                    return '<span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-ws-muted text-stone-700 dark:bg-ws-dark-muted dark:text-stone-200">Penyesuaian</span>';
                })
                ->addColumn('qty_in', static fn (StampDutyRecord $rec): string => (int) $rec->quantity_purchased > 0 ? '+'.number_format((int) $rec->quantity_purchased, 0, ',', '.') : '-')
                ->addColumn('qty_out', static fn (StampDutyRecord $rec): string => (int) $rec->quantity_sold > 0 ? '-'.number_format((int) $rec->quantity_sold, 0, ',', '.') : '-')
                ->addColumn('stock_label', static fn (StampDutyRecord $rec): string => number_format((int) $rec->remaining_stock, 0, ',', '.').' pcs')
                ->addColumn('formatted_amount', static fn (StampDutyRecord $rec): string => 'Rp '.number_format((float) $rec->amount, 0, ',', '.'))
                ->addColumn('staff_name', static fn (StampDutyRecord $rec): string => e($rec->cashier?->full_name ?? 'Sistem'))
                ->addColumn('notes_text', static fn (StampDutyRecord $rec): string => e($rec->notes ?? '-'))
                ->rawColumns(['movement_badge'])
                ->toJson();
        }

        $summaryRecords = $baseQuery->get();
        $totalRecords = $summaryRecords->count();

        $currentStock = (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0);
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);

        $totalPurchased = (int) $summaryRecords->sum('quantity_purchased');
        $totalSold = (int) $summaryRecords->sum('quantity_sold');
        $totalRestockCost = round((float) $summaryRecords->where('quantity_purchased', '>', 0)->sum('amount'), 2);
        $totalSaleRevenue = round((float) $summaryRecords->where('quantity_sold', '>', 0)->sum('amount'), 2);
        $estimatedProfit = round($totalSaleRevenue - ($totalSold * $stampCostPrice), 2);

        return view('admin.stamps', [
            'totalRecords' => $totalRecords,
            'currentStock' => $currentStock,
            'stampCostPrice' => $stampCostPrice,
            'stampSellingPrice' => $stampSellingPrice,
            'totalPurchased' => $totalPurchased,
            'totalSold' => $totalSold,
            'totalRestockCost' => $totalRestockCost,
            'totalSaleRevenue' => $totalSaleRevenue,
            'estimatedProfit' => $estimatedProfit,
            'movementType' => $movementType,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'periodLabel' => $dateRange['period_label'],
        ]);
    }

    /**
     * Ekspor laporan mutasi stok materai ke format Excel atau PDF.
     */
    public function exportStamps(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $movementType = $this->extractStampMovementType($request);
        $records = $this->buildStampsQuery($movementType, $dateRange)->get();

        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);
        $totalPurchased = (int) $records->sum('quantity_purchased');
        $totalSold = (int) $records->sum('quantity_sold');
        $totalRestockCost = round((float) $records->where('quantity_purchased', '>', 0)->sum('amount'), 2);
        $totalSaleRevenue = round((float) $records->where('quantity_sold', '>', 0)->sum('amount'), 2);
        $estimatedProfit = round($totalSaleRevenue - ($totalSold * $stampCostPrice), 2);

        $movementLabel = match ($movementType) {
            'restock' => 'Restock Masuk',
            'sale' => 'Penjualan Keluar',
            'adjustment' => 'Penyesuaian / Batal',
            default => 'Semua Mutasi',
        };

        $metadata = $exporter->buildMetadata(
            $dateRange['period_label'],
            ['Jenis Pergerakan: '.$movementLabel],
            $records->count().' catatan'
        );

        $dateSuffix = now()->format('Ymd_His');
        $filename = "audit_stok_materai_siap46_{$dateSuffix}";

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Jenis Mutasi',
                'Masuk (Pcs)',
                'Keluar (Pcs)',
                'Sisa Stok (Pcs)',
                'Nominal (Rp)',
                'Petugas',
                'Keterangan',
            ];

            $rows = [];
            foreach ($records as $idx => $rec) {
                $kind = $this->resolveStampMovementLabel($rec);
                $rows[] = [
                    $idx + 1,
                    $rec->record_date?->format('d/m/Y') ?? '-',
                    $kind,
                    (int) $rec->quantity_purchased,
                    (int) $rec->quantity_sold,
                    (int) $rec->remaining_stock,
                    (float) $rec->amount,
                    $rec->cashier?->full_name ?? 'Sistem',
                    $rec->notes ?? '-',
                ];
            }

            $totalRow = [
                '',
                'TOTAL',
                '-',
                $totalPurchased,
                $totalSold,
                (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0),
                $totalSaleRevenue,
                '-',
                'Modal Restock: Rp '.number_format($totalRestockCost, 0, ',', '.'),
            ];

            return $exporter->downloadExcel(
                "{$filename}.xlsx",
                'Laporan Audit Stok & Mutasi Materai SIAP46',
                $metadata,
                $headers,
                $rows,
                [6],
                [0, 3, 4, 5],
                $totalRow
            );
        }

        return $exporter->downloadPdf(
            "{$filename}.pdf",
            'admin.exports.stamps-pdf',
            [
                'reportTitle' => 'Laporan Audit Stok & Mutasi Materai SIAP46',
                'metadata' => $metadata,
                'records' => $records,
                'currentStock' => (int) (StampDutyRecord::latest('id')->value('remaining_stock') ?? 0),
                'totalPurchased' => $totalPurchased,
                'totalSold' => $totalSold,
                'totalRestockCost' => $totalRestockCost,
                'totalSaleRevenue' => $totalSaleRevenue,
                'estimatedProfit' => $estimatedProfit,
            ],
            'landscape'
        );
    }

    /**
     * Perbarui harga jual dan harga modal (beli) materai pada pengaturan sistem.
     */
    public function updateStampSettings(Request $request): RedirectResponse
    {
        // Validasi harga jual tidak boleh lebih kecil dari harga beli (modal) materai
        $validated = $request->validate([
            'stamp_selling_price' => ['required', 'numeric', 'min:0', 'gte:stamp_cost_price'],
            'stamp_cost_price' => ['required', 'numeric', 'min:0'],
        ], [
            'stamp_selling_price.required' => 'Harga jual materai wajib diisi.',
            'stamp_selling_price.numeric' => 'Harga jual materai harus berupa angka.',
            'stamp_selling_price.min' => 'Harga jual materai tidak boleh negatif.',
            'stamp_selling_price.gte' => 'Harga jual materai tidak boleh lebih kecil dari harga beli (modal).',
            'stamp_cost_price.required' => 'Harga beli (modal) materai wajib diisi.',
            'stamp_cost_price.numeric' => 'Harga beli (modal) materai harus berupa angka.',
            'stamp_cost_price.min' => 'Harga beli (modal) materai tidak boleh negatif.',
        ]);

        // Simpan harga jual dan harga modal materai dalam satuan rupiah bulat
        Setting::setValue(Setting::STAMP_SELLING_PRICE, (int) round((float) $validated['stamp_selling_price']));
        Setting::setValue(Setting::STAMP_COST_PRICE, (int) round((float) $validated['stamp_cost_price']));

        return back()->with('success', 'Pengaturan harga jual & harga modal materai berhasil diperbarui!');
    }

    private function extractStampMovementType(Request $request): string
    {
        $movement = strtolower(trim((string) $request->query('movement_type', 'all')));

        return in_array($movement, ['all', 'restock', 'sale', 'adjustment'], true) ? $movement : 'all';
    }

    /**
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildStampsQuery(string $movementType, array $dateRange): Builder
    {
        // Terapkan filter rentang tanggal dan jenis pergerakan stok (restock/sale/adjustment)
        return StampDutyRecord::with('cashier')
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('record_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('record_date', '<=', $dateRange['end_date']))
            ->when($movementType === 'restock', fn (Builder $q) => $q->where('quantity_purchased', '>', 0))
            ->when($movementType === 'sale', fn (Builder $q) => $q->where('quantity_sold', '>', 0))
            ->when($movementType === 'adjustment', function (Builder $q): void {
                $q->where('quantity_purchased', '=', 0)
                    ->where('quantity_sold', '=', 0);
            })
            ->orderByDesc('record_date')
            ->orderByDesc('id');
    }

    private function resolveStampMovementLabel(StampDutyRecord $record): string
    {
        // Ubah angka pergerakan stok menjadi label teks yang mudah dibaca pada tabel/ekspor
        if ((int) $record->quantity_purchased > 0) {
            return 'Restock Masuk';
        }

        if ((int) $record->quantity_sold > 0) {
            return 'Penjualan';
        }

        return 'Penyesuaian / Batal';
    }
}
