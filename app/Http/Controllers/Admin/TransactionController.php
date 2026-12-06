<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use App\Services\BniTrailService;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

class TransactionController extends Controller
{
    public function transactions(Request $request): View|JsonResponse
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = Transaction::extractReportFilters($request);

        if ($request->ajax()) {
            $query = Transaction::filterReport($filters, $dateRange);

            return DataTables::eloquent($query)
                ->addColumn('trx_number_label', static fn (Transaction $trx): string => '<span class="font-semibold text-gray-700 dark:text-zinc-300">#'.e($trx->transaction_number).'</span>')
                ->addColumn('formatted_date', static fn (Transaction $trx): string => $trx->transaction_date?->format('d/m/Y') ?? '-')
                ->addColumn('customer_info', static function (Transaction $trx): string {
                    $name = e($trx->customer?->customer_name ?? '-');
                    $ident = e($trx->customer?->customer_identifier ?? '-');

                    return '<div class="font-medium text-gray-800 dark:text-zinc-100">'.$name.'</div>'
                        .'<div class="text-xs text-gray-400 dark:text-zinc-500 font-mono">'.$ident.'</div>';
                })
                ->addColumn('type_name', static fn (Transaction $trx): string => e($trx->transactionType?->name ?? '-'))
                ->addColumn('cashier_name', static fn (Transaction $trx): string => e($trx->cashier?->full_name ?? '-'))
                ->addColumn('formatted_amount', static fn (Transaction $trx): string => 'Rp '.number_format((float) $trx->amount, 0, ',', '.'))
                ->addColumn('formatted_admin_fee', static fn (Transaction $trx): string => 'Rp '.number_format((float) $trx->admin_fee, 0, ',', '.'))
                ->addColumn('formatted_total', static fn (Transaction $trx): string => '<span class="font-bold text-gray-900 dark:text-white">Rp '.number_format((float) $trx->total_payment, 0, ',', '.').'</span>')
                ->addColumn('formatted_cash', static fn (Transaction $trx): string => $trx->cash_received !== null ? 'Rp '.number_format((float) $trx->cash_received, 0, ',', '.') : '-')
                ->addColumn('formatted_change', static fn (Transaction $trx): string => $trx->change_amount !== null ? 'Rp '.number_format((float) $trx->change_amount, 0, ',', '.') : '-')
                ->addColumn('action', static function (Transaction $trx): string {
                    $deleteUrl = route('admin.transactions.destroy', $trx->id);
                    $customerLabel = addslashes($trx->customer?->customer_name ?? 'Nasabah');
                    $trxNumber = e($trx->transaction_number);
                    $csrf = csrf_field();
                    $method = method_field('DELETE');

                    return '<form method="POST" action="'.$deleteUrl.'" onsubmit="return confirm(\'Apakah Anda yakin ingin menghapus transaksi #'.$trxNumber.' ('.$customerLabel.')? Data yang dihapus tidak dapat dikembalikan.\')" class="inline">'
                        .$csrf.$method
                        .'<button type="submit" class="text-xs text-red-600 dark:text-red-400 hover:text-red-800 dark:hover:text-red-300 bg-red-50 dark:bg-red-500/10 hover:bg-red-100 dark:hover:bg-red-500/20 border border-red-200 dark:border-red-500/30 px-3 py-1 rounded-md font-medium transition-colors cursor-pointer">Hapus</button>'
                        .'</form>';
                })
                ->rawColumns(['trx_number_label', 'customer_info', 'formatted_total', 'action'])
                ->toJson();
        }

        $transactions = Transaction::filterReport($filters, $dateRange)
            ->paginate(15)
            ->withQueryString();

        $transactionTypes = TransactionType::orderBy('name')->get(['id', 'name']);
        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);

        return view('admin.transactions', [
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

    public function exportTransactions(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = Transaction::extractReportFilters($request);

        $transactions = Transaction::filterReport($filters, $dateRange)->get();

        $totalAmount = (float) $transactions->sum('amount');
        $totalAdminFee = (float) $transactions->sum('admin_fee');
        $totalPayment = (float) $transactions->sum('total_payment');

        $filterNotes = [];
        if ($filters['transaction_type_id'] !== null) {
            $typeName = TransactionType::where('id', $filters['transaction_type_id'])->value('name');
            if ($typeName) {
                $filterNotes[] = 'Jenis: '.$typeName;
            }
        }
        if ($filters['cashier_id'] !== null) {
            $cashierName = User::where('id', $filters['cashier_id'])->value('full_name');
            if ($cashierName) {
                $filterNotes[] = 'Kasir: '.$cashierName;
            }
        }
        if ($filters['search'] !== '') {
            $filterNotes[] = 'Cari: "'.$filters['search'].'"';
        }

        $metadata = $exporter->buildMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $transactions->count().' transaksi',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No. Trx',
                'Tanggal',
                'Nama Nasabah',
                'No. Rekening / ID',
                'Jenis Transaksi',
                'Kasir',
                'Nominal',
                'Biaya Admin',
                'Total Bayar',
                'Uang Dibayar',
                'Kembalian',
                'Saldo BNI Setelah',
                'Catatan',
            ];

            $rows = $transactions->map(static function (Transaction $trx): array {
                return [
                    '#'.$trx->transaction_number,
                    $trx->transaction_date?->format('d/m/Y') ?? '-',
                    $trx->customer?->customer_name ?? '-',
                    $trx->customer?->customer_identifier ?? '-',
                    $trx->transactionType?->name ?? '-',
                    $trx->cashier?->full_name ?? '-',
                    (float) $trx->amount,
                    (float) $trx->admin_fee,
                    (float) $trx->total_payment,
                    $trx->cash_received !== null ? (float) $trx->cash_received : null,
                    $trx->change_amount !== null ? (float) $trx->change_amount : null,
                    $trx->bni_balance_after !== null ? (float) $trx->bni_balance_after : null,
                    $trx->notes ?? '-',
                ];
            })->all();

            $totalRow = [
                'TOTAL',
                '',
                $transactions->count().' Transaksi',
                '',
                '',
                '',
                $totalAmount,
                $totalAdminFee,
                $totalPayment,
                null,
                null,
                null,
                '',
            ];

            return $exporter->downloadExcel(
                "laporan_transaksi_{$dateSlug}.xlsx",
                'Laporan Transaksi — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [6, 7, 8, 9, 10, 11],
                [],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "laporan_transaksi_{$dateSlug}.pdf",
            'admin.exports.transactions-pdf',
            [
                'reportTitle' => 'Laporan Transaksi Agen BNI 46',
                'metadata' => $metadata,
                'transactions' => $transactions,
                'summary' => [
                    'count' => $transactions->count(),
                    'total_amount' => $totalAmount,
                    'total_admin_fee' => $totalAdminFee,
                    'total_payment' => $totalPayment,
                ],
            ],
            'landscape',
        );
    }

    public function destroyTransaction(Transaction $transaction, BniTrailService $bniTrail): RedirectResponse
    {
        $txDate = $transaction->transaction_date
            ? Carbon::parse($transaction->transaction_date)
            : today();

        if (DailyRecap::isLockedForDate($txDate)) {
            return redirect()->route('admin.transactions')->with(
                'error',
                'Transaksi #'.$transaction->transaction_number.' tidak dapat dihapus karena laporan EOD tanggal '.$txDate->format('d/m/Y').' sudah diverifikasi Guru.'
            );
        }

        $trxNumber = $transaction->transaction_number;
        $txTypeName = $transaction->transactionType?->name ?? 'Transaksi';
        $txAmount = (float) $transaction->amount;

        DB::transaction(function () use ($transaction, $txDate, $bniTrail): void {
            $recap = DailyRecap::whereDate('recap_date', $txDate)->first();

            // Tentukan saldo awal hari sebelum transaksi pertama untuk rekalkulasi rantai BNI
            $startingBalance = null;
            if ($recap && $recap->opening_bni_balance !== null) {
                $startingBalance = (float) $recap->opening_bni_balance;
            } else {
                $firstTrackedTx = Transaction::with('transactionType')
                    ->whereDate('transaction_date', $txDate)
                    ->whereNotNull('bni_balance_after')
                    ->orderBy('id')
                    ->first();

                if ($firstTrackedTx) {
                    $firstType = $firstTrackedTx->transactionType;
                    if ($firstType?->isMaterai()) {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after;
                    } elseif ($firstType?->isTarikTunai()) {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after - (float) $firstTrackedTx->amount;
                    } else {
                        $startingBalance = (float) $firstTrackedTx->bni_balance_after + (float) $firstTrackedTx->amount;
                    }
                }
            }

            $isMaterai = $transaction->transactionType?->isMaterai() ?? false;

            if ($isMaterai) {
                $relatedStamp = StampDutyRecord::whereDate('record_date', $txDate)
                    ->where('quantity_sold', '>', 0)
                    ->where('notes', 'like', '%(Transaksi #'.$transaction->transaction_number.')%')
                    ->latest('id')
                    ->first();

                $defaultSellPrice = max(1, Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000));
                $quantityToRestore = $relatedStamp ? (int) $relatedStamp->quantity_sold : 0;
                if ($quantityToRestore <= 0) {
                    $quantityToRestore = (int) max(1, round($transaction->amount / $defaultSellPrice));
                }

                if ($relatedStamp) {
                    StampDutyRecord::where('id', '>', $relatedStamp->id)
                        ->increment('remaining_stock', $quantityToRestore);

                    $relatedStamp->delete();
                } else {
                    $latestStamp = StampDutyRecord::latest('id')->first();
                    $currentStock = $latestStamp ? (int) $latestStamp->remaining_stock : 0;
                    StampDutyRecord::create([
                        'record_date' => today(),
                        'quantity_sold' => 0,
                        'quantity_purchased' => 0,
                        'remaining_stock' => $currentStock + $quantityToRestore,
                        'amount' => 0,
                        'cashier_id' => auth()->id(),
                        'notes' => "Pengembalian Stok (Pembatalan Transaksi #{$transaction->transaction_number} - {$quantityToRestore} pcs)",
                    ]);
                }
            }

            $customer = $transaction->customer;
            $transaction->delete();

            if ($customer && $customer->transactions()->count() === 0) {
                $customer->delete();
            }

            if ($startingBalance !== null) {
                $bniTrail->recalculateForDate(Carbon::parse($txDate), $startingBalance);
            }
        });

        DailyRecap::markNeedsEodUpdateForDate($txDate, [
            'action' => 'transaction_deleted',
            'title' => 'Hapus Transaksi #'.$trxNumber,
            'detail' => $txTypeName.' • Rp '.number_format($txAmount, 0, ',', '.'),
            'actor' => auth()->user()?->full_name ?? auth()->user()?->username ?? 'Admin',
        ]);

        return redirect()->route('admin.transactions')
            ->with('success', "Transaksi #{$trxNumber} berhasil dihapus.");
    }
}
