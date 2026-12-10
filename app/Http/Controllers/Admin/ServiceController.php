<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Services\ReportExportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk mengelola katalog jenis layanan transaksi beserta tarif admin dan fee agen.
 */
class ServiceController extends Controller
{
    /**
     * Tampilkan daftar layanan transaksi atau layani data tabel AJAX.
     */
    public function services(Request $request): View|JsonResponse
    {
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);

        if ($request->ajax()) {
            $query = TransactionType::orderByDesc('is_active')->orderBy('name');

            return DataTables::eloquent($query)
                ->addColumn('formatted_admin_fee', static function (TransactionType $service) use ($stampSellingPrice): string {
                    if ($service->isMaterai()) {
                        return '<span class="text-xs font-normal text-gray-500 dark:text-zinc-400">Rp 0 (Jual Rp '.number_format($stampSellingPrice, 0, ',', '.').')</span>';
                    }

                    return 'Rp '.number_format((float) $service->default_admin_fee, 0, ',', '.');
                })
                ->addColumn('formatted_agent_fee', static function (TransactionType $service): string {
                    if ($service->isMaterai()) {
                        return '<span class="text-xs font-normal text-gray-500 dark:text-zinc-400">Rp 0</span>';
                    }

                    return 'Rp '.number_format((float) $service->default_agent_fee, 0, ',', '.');
                })
                ->addColumn('description_text', static fn (TransactionType $service): string => e($service->description ?: '-'))
                ->addColumn('status_badge', static function (TransactionType $service): string {
                    if ($service->is_active) {
                        return '<span class="inline-flex items-center text-xs font-medium bg-green-100 dark:bg-emerald-500/15 text-green-800 dark:text-emerald-300 px-2.5 py-0.5 rounded-full">Aktif</span>';
                    }

                    return '<span class="inline-flex items-center text-xs font-medium bg-ws-muted dark:bg-ws-dark-muted text-stone-600 dark:text-stone-400 px-2.5 py-0.5 rounded-full">Nonaktif</span>';
                })
                ->addColumn('action', static function (TransactionType $service): string {
                    $isMaterai = $service->isMaterai();
                    $args = implode(', ', [
                        json_encode($service->id),
                        json_encode($service->name),
                        json_encode((float) $service->default_admin_fee),
                        json_encode((float) $service->default_agent_fee),
                        json_encode($service->description ?? ''),
                        json_encode((bool) $service->is_active),
                        json_encode($isMaterai),
                    ]);

                    $editBtn = '<button type="button" onclick=\''.e('openServiceModal('.$args.')').'\' class="text-xs text-teal-700 dark:text-teal-300 bg-teal-50 dark:bg-teal-500/15 hover:bg-teal-100 dark:hover:bg-teal-500/25 border border-teal-200 dark:border-teal-500/30 px-3 py-1 rounded-md font-medium transition-colors cursor-pointer">Edit Tarif</button>';
                    $deleteForm = '<form method="POST" action="'.route('admin.services.destroy', $service).'" onsubmit="return confirm(\'Yakin ingin menghapus layanan '.addslashes($service->name).'?\')">'
                        .csrf_field().method_field('DELETE')
                        .'<button type="submit" class="text-xs text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-500/15 hover:bg-red-100 dark:hover:bg-red-500/25 border border-red-200 dark:border-red-500/30 px-2.5 py-1 rounded-md font-medium transition-colors cursor-pointer">Hapus</button>'
                        .'</form>';

                    return '<div class="inline-flex items-center gap-1.5">'.$editBtn.$deleteForm.'</div>';
                })
                ->rawColumns(['formatted_admin_fee', 'formatted_agent_fee', 'status_badge', 'action'])
                ->toJson();
        }

        $totalServices = TransactionType::count();

        $defaultAdminFee = TransactionType::DEFAULT_ADMIN_FEE;
        $defaultAgentFee = TransactionType::DEFAULT_AGENT_FEE;

        return view('admin.services', compact('totalServices', 'stampSellingPrice', 'defaultAdminFee', 'defaultAgentFee'));
    }

    /**
     * Ekspor daftar layanan dan tarif resmi loket ke format Excel atau PDF.
     */
    public function exportServices(string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $services = TransactionType::orderByDesc('is_active')->orderBy('name')->get();

        $metadata = $exporter->buildMetadata(
            'Master Data Layanan',
            ['Harga Jual Materai: Rp '.number_format($stampSellingPrice, 0, ',', '.')],
            $services->count().' layanan',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Nama Layanan',
                'Kode',
                'Tarif Admin',
                'Fee Agen',
                'Keterangan',
                'Status',
            ];

            $rows = $services->values()->map(static function (TransactionType $service, int $index) use ($stampSellingPrice): array {
                $description = $service->description ?: '-';
                if ($service->isMaterai()) {
                    $materaiNote = 'Harga jual Rp '.number_format($stampSellingPrice, 0, ',', '.');
                    $description = $description === '-' ? $materaiNote : $description.' ('.$materaiNote.')';
                }

                return [
                    $index + 1,
                    $service->name,
                    $service->code,
                    $service->isMaterai() ? 0 : (float) $service->default_admin_fee,
                    $service->isMaterai() ? 0 : (float) $service->default_agent_fee,
                    $description,
                    $service->is_active ? 'Aktif' : 'Nonaktif',
                ];
            })->all();

            return $exporter->downloadExcel(
                "laporan_layanan_tarif_{$dateSlug}.xlsx",
                'Daftar Layanan & Tarif — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [3, 4],
                [0],
            );
        }

        $activeCount = $services->where('is_active', true)->count();

        return $exporter->downloadPdf(
            "laporan_layanan_tarif_{$dateSlug}.pdf",
            'admin.exports.services-pdf',
            [
                'reportTitle' => 'Daftar Layanan & Tarif Resmi Loket',
                'metadata' => $metadata,
                'services' => $services,
                'stampSellingPrice' => $stampSellingPrice,
                'summary' => [
                    'total' => $services->count(),
                    'active' => $activeCount,
                    'inactive' => $services->count() - $activeCount,
                ],
            ],
            'portrait',
        );
    }

    /**
     * Tambahkan layanan transaksi baru dengan kode slug unik (tarif materai otomatis 0).
     */
    public function storeService(Request $request): RedirectResponse
    {
        $validated = $this->validateServiceRequest($request);

        // Buat slug kode layanan unik agar tidak bentrok dengan layanan yang sudah ada
        $baseCode = Str::slug($validated['name'], '_');
        if ($baseCode === '') {
            $baseCode = 'layanan';
        }

        $code = $baseCode;
        $suffix = 2;
        while (TransactionType::where('code', $code)->exists()) {
            $code = $baseCode.'_'.$suffix;
            $suffix++;
        }

        // Tarif layanan materai dikunci 0 karena margin diambil dari selisih harga jual & modal
        $service = new TransactionType([
            'code' => $code,
            'name' => trim($validated['name']),
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        $service->default_admin_fee = $service->isMaterai()
            ? 0
            : (float) $validated['default_admin_fee'];
        $service->default_agent_fee = $service->isMaterai()
            ? 0
            : (float) $validated['default_agent_fee'];
        $service->save();

        return redirect()->route('admin.services')->with('success', 'Layanan '.$service->name.' berhasil ditambahkan!');
    }

    /**
     * Perbarui nama, tarif, deskripsi, dan status aktif layanan transaksi.
     */
    public function updateService(Request $request, TransactionType $transactionType): RedirectResponse
    {
        $validated = $this->validateServiceRequest($request);

        // Perbarui nama, tarif (materai tetap 0), deskripsi, dan status aktif
        $adminFee = $transactionType->isMaterai()
            ? 0
            : (float) $validated['default_admin_fee'];
        $agentFee = $transactionType->isMaterai()
            ? 0
            : (float) $validated['default_agent_fee'];

        $transactionType->update([
            'name' => trim($validated['name']),
            'default_admin_fee' => $adminFee,
            'default_agent_fee' => $agentFee,
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => (bool) $validated['is_active'],
        ]);

        return redirect()->route('admin.services')->with('success', 'Layanan '.$transactionType->name.' berhasil diperbarui!');
    }

    /**
     * Hapus layanan transaksi jika belum pernah memiliki riwayat transaksi maupun data nasabah.
     */
    public function destroyService(TransactionType $transactionType): RedirectResponse
    {
        // Cegah penghapusan layanan yang sudah dipakai di transaksi atau data nasabah
        $hasUsage = Transaction::where('transaction_type_id', $transactionType->id)->exists()
            || Customer::where('transaction_type_id', $transactionType->id)->exists();

        if ($hasUsage) {
            return back()->withErrors([
                'service' => 'Layanan '.$transactionType->name.' tidak dapat dihapus karena sudah memiliki riwayat transaksi atau pelanggan. Silakan nonaktifkan layanan ini.',
            ]);
        }

        $name = $transactionType->name;
        $transactionType->delete();

        return redirect()->route('admin.services')->with('success', 'Layanan '.$name.' berhasil dihapus!');
    }

    /**
     * Validasi input form tambah/edit layanan.
     *
     * @return array<string, mixed>
     */
    private function validateServiceRequest(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'default_admin_fee' => ['required', 'numeric', 'min:0'],
            'default_agent_fee' => ['required', 'numeric', 'min:0', 'lte:default_admin_fee'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama layanan wajib diisi.',
            'default_admin_fee.required' => 'Tarif admin wajib diisi.',
            'default_admin_fee.numeric' => 'Tarif admin harus berupa angka.',
            'default_admin_fee.min' => 'Tarif admin tidak boleh bernilai negatif.',
            'default_agent_fee.required' => 'Fee agen wajib diisi.',
            'default_agent_fee.numeric' => 'Fee agen harus berupa angka.',
            'default_agent_fee.min' => 'Fee agen tidak boleh bernilai negatif.',
            'default_agent_fee.lte' => 'Fee agen tidak boleh melebihi Tarif Admin.',
        ]);
    }
}
