<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\TransactionType;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk mengelola data nasabah (daftar, ubah identitas/default, dan hapus).
 */
class CustomerController extends Controller
{
    /**
     * Tampilkan halaman daftar nasabah atau layani permintaan DataTables AJAX.
     */
    public function customers(Request $request): View|JsonResponse
    {
        [$baseQuery, $search, $selectedTypeId, $defaultFilter] = $this->buildCustomersFilterQuery($request);

        // Layani permintaan server-side DataTables jika dipanggil lewat AJAX
        if ($request->ajax()) {
            return DataTables::eloquent($baseQuery)
                ->addColumn('service_name', static fn (Customer $c): string => e($c->transactionType?->name ?? '-'))
                ->addColumn('status_badge', static function (Customer $c): string {
                    if ($c->is_default) {
                        return '<span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-teal-100 text-teal-800 dark:bg-teal-500/15 dark:text-teal-300">Default</span>';
                    }

                    return '<span class="text-xs px-2.5 py-0.5 rounded-full font-medium bg-ws-muted text-stone-600 dark:bg-ws-dark-muted dark:text-stone-300">Reguler</span>';
                })
                ->addColumn('editor_name', static fn (Customer $c): string => e($c->editor?->full_name ?? '-'))
                ->addColumn('action', static function (Customer $c): string {
                    $payload = e(json_encode([
                        'id' => $c->id,
                        'name' => $c->customer_name,
                        'identifier' => $c->customer_identifier,
                        'type_name' => $c->transactionType?->name ?? '-',
                        'is_spp' => $c->transactionType?->isSpp() ?? false,
                        'is_default' => (bool) $c->is_default,
                        'update_url' => route('admin.customers.update', $c->id),
                    ]));

                    $editBtn = '<button type="button" data-customer="'.$payload.'" onclick="openCustomerEditModal(JSON.parse(this.dataset.customer))" class="text-xs font-medium text-teal-600 dark:text-teal-400 hover:underline cursor-pointer">Edit</button>';

                    if ($c->transactions_count === 0) {
                        $deleteUrl = route('admin.customers.destroy', $c->id);
                        $confirmName = addslashes($c->customer_name);
                        $actionCol = '<form method="POST" action="'.$deleteUrl.'" onsubmit="return confirm(\'Hapus identitas nasabah '.$confirmName.'?\')">'
                            .csrf_field().method_field('DELETE')
                            .'<button type="submit" class="text-xs font-medium text-red-600 dark:text-red-400 hover:underline cursor-pointer">Hapus</button>'
                            .'</form>';
                    } else {
                        $actionCol = '<span class="text-xs text-gray-400 dark:text-zinc-600 cursor-not-allowed" title="Tidak dapat dihapus karena masih memiliki riwayat transaksi">Terkunci</span>';
                    }

                    return '<div class="inline-flex items-center gap-3">'.$editBtn.$actionCol.'</div>';
                })
                ->rawColumns(['status_badge', 'action'])
                ->toJson();
        }

        $totalCustomers = $baseQuery->count();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name', 'code']);

        return view('admin.customers', compact(
            'totalCustomers',
            'transactionTypes',
            'search',
            'selectedTypeId',
            'defaultFilter'
        ));
    }

    /**
     * Ekspor daftar nasabah ke format Excel atau PDF sesuai filter yang sedang aktif.
     */
    public function exportCustomers(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        [$baseQuery, $search, $selectedTypeId, $defaultFilter] = $this->buildCustomersFilterQuery($request);

        $customers = $baseQuery->get();

        $filterNotes = [];
        if ($search !== '') {
            $filterNotes[] = 'Cari: "'.$search.'"';
        }
        if ($selectedTypeId !== null) {
            $typeName = TransactionType::where('id', $selectedTypeId)->value('name');
            if ($typeName) {
                $filterNotes[] = 'Layanan: '.$typeName;
            }
        }
        if ($defaultFilter === '1') {
            $filterNotes[] = 'Status: Identitas Default';
        } elseif ($defaultFilter === '0') {
            $filterNotes[] = 'Status: Non-Default';
        }

        $metadata = $exporter->buildMetadata(
            'Semua Data',
            $filterNotes,
            $customers->count().' nasabah',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Nama Nasabah',
                'Layanan',
                'Nomor / ID Identitas',
                'Status Default',
                'Riwayat Trx',
                'Terakhir Diedit',
            ];

            $rows = $customers->values()->map(static function (Customer $customer, int $index): array {
                return [
                    $index + 1,
                    $customer->customer_name,
                    $customer->transactionType?->name ?? '-',
                    $customer->customer_identifier,
                    $customer->is_default ? 'Default' : 'Reguler',
                    (int) $customer->transactions_count,
                    $customer->editor?->full_name ?? '-',
                ];
            })->all();

            return $exporter->downloadExcel(
                "laporan_nasabah_{$dateSlug}.xlsx",
                'Daftar Data Nasabah — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [],
                [0, 5],
            );
        }

        $defaultCount = $customers->where('is_default', true)->count();
        $totalTransactions = (int) $customers->sum('transactions_count');

        return $exporter->downloadPdf(
            "laporan_nasabah_{$dateSlug}.pdf",
            'admin.exports.customers-pdf',
            [
                'reportTitle' => 'Daftar Data Nasabah SIAP46',
                'metadata' => $metadata,
                'customers' => $customers,
                'summary' => [
                    'total' => $customers->count(),
                    'default' => $defaultCount,
                    'regular' => $customers->count() - $defaultCount,
                    'transactions' => $totalTransactions,
                ],
            ],
            'portrait',
        );
    }

    /**
     * Menyusun query filter daftar nasabah beserta nilai filter aktif untuk tampilan dan ekspor.
     *
     * @return array{0: Builder<Customer>, 1: string, 2: ?int, 3: string}
     */
    private function buildCustomersFilterQuery(Request $request): array
    {
        $search = trim((string) $request->query('search', ''));
        $selectedTypeId = $request->filled('transaction_type_id') ? (int) $request->query('transaction_type_id') : null;
        $defaultFilter = trim((string) $request->query('is_default', ''));

        $baseQuery = Customer::with(['transactionType', 'editor'])
            ->withCount('transactions')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $q) use ($search): void {
                    $q->where('customer_name', 'like', "%{$search}%")
                        ->orWhere('customer_identifier', 'like', "%{$search}%");
                });
            })
            ->when($selectedTypeId !== null, fn (Builder $q) => $q->where('transaction_type_id', $selectedTypeId))
            ->when($defaultFilter === '1', fn (Builder $q) => $q->where('is_default', true))
            ->when($defaultFilter === '0', fn (Builder $q) => $q->where('is_default', false))
            ->orderByDesc('is_default')
            ->orderBy('customer_name');

        return [$baseQuery, $search, $selectedTypeId, $defaultFilter];
    }

    /**
     * Perbarui data nasabah, termasuk penandaan identitas default dan prefiks nomor SPP.
     */
    public function updateCustomer(Request $request, Customer $customer): RedirectResponse
    {
        $customer->loadMissing('transactionType');

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_identifier' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'boolean'],
        ], [
            'customer_name.required' => 'Nama nasabah wajib diisi.',
            'customer_identifier.required' => 'Nomor / ID identitas nasabah wajib diisi.',
        ]);

        // Normalisasi prefiks SPP dan cegah duplikasi nomor identitas pada layanan yang sama
        $customerName = trim($validated['customer_name']);
        $customerIdent = trim($validated['customer_identifier']);

        if ($customer->transactionType?->isSpp() && ! str_starts_with($customerIdent, '98844565')) {
            $customerIdent = '98844565'.$customerIdent;
        }

        $duplicateExists = Customer::where('transaction_type_id', $customer->transaction_type_id)
            ->where('customer_identifier', $customerIdent)
            ->where('id', '!=', $customer->id)
            ->exists();

        if ($duplicateExists) {
            return back()->withErrors([
                'customer_identifier' => "Nomor identitas {$customerIdent} sudah terdaftar pada layanan {$customer->transactionType?->name}.",
            ])->withInput();
        }

        $isDefault = $request->boolean('is_default');

        // Simpan pembaruan data nasabah sekaligus mencatat siapa yang terakhir mengedit
        DB::transaction(function () use ($customer, $customerName, $customerIdent, $isDefault): void {
            // Pastikan hanya ada satu identitas default per nama nasabah dan jenis layanan
            if ($isDefault) {
                Customer::where('transaction_type_id', $customer->transaction_type_id)
                    ->where('id', '!=', $customer->id)
                    ->whereRaw('LOWER(customer_name) = ?', [strtolower($customerName)])
                    ->update(['is_default' => false]);
            }

            $customer->update([
                'customer_name' => $customerName,
                'customer_identifier' => $customerIdent,
                'is_default' => $isDefault,
                'last_edited_by' => auth()->id(),
            ]);
        });

        return redirect()->route('admin.customers')
            ->with('success', 'Data nasabah '.$customerName.' berhasil diperbarui.');
    }

    /**
     * Hapus data nasabah jika belum pernah digunakan dalam transaksi apa pun.
     */
    public function destroyCustomer(Customer $customer): RedirectResponse
    {
        // Tolak penghapusan jika nasabah masih terhubung dengan riwayat transaksi
        if ($customer->transactions()->exists()) {
            return redirect()->route('admin.customers')->with(
                'error',
                "Nasabah {$customer->customer_name} ({$customer->customer_identifier}) tidak dapat dihapus karena masih memiliki riwayat transaksi terkait."
            );
        }

        $name = $customer->customer_name;
        $customer->delete();

        return redirect()->route('admin.customers')
            ->with('success', "Data nasabah {$name} berhasil dihapus.");
    }
}
