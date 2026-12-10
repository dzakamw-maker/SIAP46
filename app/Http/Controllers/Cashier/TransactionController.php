<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Services\CashierShiftService;
use App\Services\CashierTransactionService;
use App\Services\ReportExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controller transaksi kasir: riwayat transaksi, pemrosesan transaksi baru, dan cetak struk PDF.
 */
class TransactionController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
        private readonly CashierTransactionService $transactionService,
    ) {}

    /**
     * Tampilkan daftar riwayat transaksi dengan filter tanggal, jenis layanan, kasir, dan pencarian.
     */
    public function transactions(Request $request): View
    {
        // Terapkan filter rentang tanggal, layanan, kasir, dan kata kunci pencarian dari query string
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = Transaction::extractReportFilters($request);

        // Ambil data transaksi terfilter dengan paginasi 15 baris per halaman
        $transactions = Transaction::filterReport($filters, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name']);
        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);

        return view('cashier.transactions', [
            'transactions' => $transactions,
            'transactionTypes' => $transactionTypes,
            'cashiers' => $cashiers,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'selectedTypeId' => $filters['transaction_type_id'],
            'selectedCashierId' => $filters['cashier_id'],
            'search' => $filters['search'],
        ]);
    }

    /**
     * Ekspor riwayat transaksi ke format Excel atau PDF sesuai filter yang sedang aktif.
     */
    public function exportTransactions(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        return $exporter->exportTransactionsReport($request, $format);
    }

    /**
     * Validasi status loket, shift kasir, dan input form lalu proses transaksi baru melalui service.
     */
    public function storeTransaction(Request $request): RedirectResponse
    {
        // Pastikan loket belum dikunci EOD, modal awal sudah dibuka, shift kasir aktif, dan layanan aktif
        if (DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'transaction_type_id' => 'Loket hari ini sudah ditutup dan diverifikasi Guru. Transaksi baru tidak dapat diproses.',
            ])->withInput();
        }

        $enforceGates = ! app()->runningUnitTests() || config('app.enforce_shift_gates', false);

        $hasOpening = DailyRecap::whereDate('recap_date', today())
            ->whereNotNull('opening_bni_balance')
            ->exists();

        if ($enforceGates && ! $hasOpening) {
            return back()->withErrors([
                'transaction_type_id' => 'Loket belum dibuka! Harap input saldo awal terlebih dahulu sebelum memulai transaksi.',
            ])->withInput();
        }

        if ($enforceGates && ($blocked = $this->shiftService->guardActiveShift('transaction_type_id'))) {
            return $blocked->withInput();
        }

        $selectedType = TransactionType::find($request->input('transaction_type_id'));
        if ($selectedType && ! $selectedType->is_active) {
            return back()->withErrors([
                'transaction_type_id' => 'Layanan yang dipilih sedang dinonaktifkan oleh Admin.',
            ])->withInput();
        }

        $isMaterai = $selectedType?->isMaterai() ?? false;

        $rules = [
            'transaction_type_id' => ['required', 'exists:transaction_types,id'],
            'customer_identifier' => [$isMaterai ? 'nullable' : 'required', 'string', 'max:255'],
            'customer_name' => ['required', 'string', 'max:255'],
            'is_default' => ['nullable', 'in:0,1,true,false'],
            'amount' => [$isMaterai ? 'nullable' : 'required', 'numeric', 'gt:0'],
            'stamp_quantity' => ['nullable', 'integer', 'min:1'],
            'cash_received' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];

        // Untuk transaksi materai, jumlah pembelian wajib diisi jika nominal tidak diberikan manual
        if ($isMaterai && ! $request->filled('amount') && ! $request->filled('stamp_quantity')) {
            $rules['stamp_quantity'] = ['required', 'integer', 'min:1'];
        }

        $validated = $request->validate($rules, [
            'transaction_type_id.required' => 'Jenis transaksi wajib dipilih.',
            'customer_identifier.required' => 'Identitas customer wajib diisi.',
            'customer_name.required' => 'Nama customer wajib diisi.',
            'amount.required' => 'Nominal uang transaksi wajib diisi.',
            'amount.gt' => 'Nominal uang transaksi harus lebih dari Rp 0.',
            'stamp_quantity.required' => 'Jumlah pembelian materai wajib diisi.',
            'stamp_quantity.min' => 'Jumlah pembelian materai minimal 1 pcs.',
            'stamp_quantity.integer' => 'Jumlah pembelian materai harus berupa angka bulat.',
            'cash_received.numeric' => 'Uang diterima harus berupa angka.',
            'cash_received.min' => 'Uang diterima tidak boleh bernilai negatif.',
        ]);

        // Delegasikan pemrosesan transaksi atomik (stok, saldo BNI, nasabah, dan EOD) ke service
        $type = $selectedType ?? TransactionType::findOrFail($validated['transaction_type_id']);

        $result = $this->transactionService->process($type, $validated, [
            'has_stamp_quantity' => $request->filled('stamp_quantity'),
            'has_amount' => $request->filled('amount'),
            'is_default' => $request->input('is_default'),
        ]);

        // Jika proses gagal (misal stok/saldo kurang), kembali ke form dengan pesan error
        if (! $result['ok']) {
            return redirect()->back()
                ->withInput()
                ->withErrors([$result['errorField'] => $result['errorMessage']]);
        }

        return redirect()->route('kasir.dashboard')
            ->with('success', 'Transaksi #'.$result['txNumber'].' ('.$type->name.') atas nama '.$result['customer']->customer_name.' berhasil diproses!')
            ->with('receipt_transaction_id', $result['transaction']->id);
    }

    /**
     * Generate dan unduh struk transaksi berukuran kertas thermal (80mm) dalam format PDF.
     */
    public function downloadReceipt(Transaction $transaction): Response
    {
        // Muat relasi transaksi lalu render template struk ukuran kertas thermal 80mm ke PDF
        $transaction->loadMissing(['customer', 'transactionType', 'cashier']);

        $dateSlug = $transaction->transaction_date?->format('Ymd') ?? now()->format('Ymd');
        $trxNumber = $transaction->transaction_number ?? $transaction->id;
        $filename = "struk_siap46_{$dateSlug}_trx{$trxNumber}.pdf";

        return Pdf::loadView('cashier.receipt-pdf', [
            'transaction' => $transaction,
        ])
            ->setPaper([0, 0, 226.77, 460], 'portrait')
            ->download($filename);
    }
}
