<?php

namespace App\Services;

use App\Models\StaffAttendance;
use App\Models\Transaction;
use App\Models\TransactionType;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service untuk mengekspor laporan operasional ke format Excel (.xlsx) dan PDF.
 */
class ReportExportService
{
    /**
     * Menyusun metadata seragam untuk header file ekspor Excel dan PDF.
     *
     * @param  array<int, string>  $filterNotes
     * @return array<string, string>
     */
    public function buildMetadata(string $periodLabel, array $filterNotes, string $countLabel): array
    {
        // Kembalikan pasangan key-value metadata untuk dicetak di bagian atas file laporan
        return [
            'Periode' => $periodLabel,
            'Filter Aktif' => empty($filterNotes) ? 'Semua Data' : implode(' | ', $filterNotes),
            'Jumlah Data' => $countLabel,
            'Dicetak Oleh' => auth()->user()?->full_name ?? 'Administrator',
            'Waktu Cetak' => now()->format('d/m/Y H:i').' '.StaffAttendance::timezoneLabel(),
        ];
    }

    /**
     * Menghasilkan dan mengunduh file Excel (.xlsx) terformat dari data tabular.
     *
     * @param  array<string, string>  $metadata
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string|int|float|null>>  $rows
     * @param  array<int, int>  $currencyColumns  Indeks kolom berbasis 0 yang diformat sebagai Rupiah.
     * @param  array<int, int>  $numericColumns  Indeks kolom berbasis 0 yang diformat sebagai angka.
     * @param  array<int, string|int|float|null>|null  $totalRow
     */
    public function downloadExcel(
        string $filename,
        string $title,
        array $metadata,
        array $headers,
        array $rows,
        array $currencyColumns = [],
        array $numericColumns = [],
        ?array $totalRow = null,
    ): StreamedResponse {
        // Inisialisasi workbook Excel baru dan hitung jumlah kolom tabel
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Laporan');

        $columnCount = max(1, count($headers));
        $lastColumn = Coordinate::stringFromColumnIndex($columnCount);

        // Baris 1: Judul utama laporan
        $sheet->setCellValue('A1', $title);
        if ($columnCount > 1) {
            $sheet->mergeCells("A1:{$lastColumn}1");
        }
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 13,
                'color' => ['rgb' => '005E6A'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        // Baris metadata periode & filter
        $currentRow = 2;
        foreach ($metadata as $label => $value) {
            $sheet->setCellValueExplicit("A{$currentRow}", $label, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$currentRow}", $value, DataType::TYPE_STRING);
            if ($columnCount > 2) {
                $sheet->mergeCells("B{$currentRow}:{$lastColumn}{$currentRow}");
            }
            $sheet->getStyle("A{$currentRow}")->getFont()->setBold(true)->setSize(10);
            $sheet->getStyle("B{$currentRow}")->getFont()->setSize(10);
            $currentRow++;
        }

        // Baris kosong pemisah sebelum tabel
        $currentRow++;
        $headerRow = $currentRow;

        // Baris header tabel
        foreach ($headers as $colIndex => $headerLabel) {
            $cell = Coordinate::stringFromColumnIndex($colIndex + 1).$headerRow;
            $sheet->setCellValueExplicit($cell, $headerLabel, DataType::TYPE_STRING);
        }

        $sheet->getStyle("A{$headerRow}:{$lastColumn}{$headerRow}")->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '005E6A'],
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'horizontal' => Alignment::HORIZONTAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $currentRow++;
        $dataStartRow = $currentRow;

        if (empty($rows)) {
            $sheet->setCellValueExplicit("A{$currentRow}", 'Tidak ada data yang sesuai dengan filter.', DataType::TYPE_STRING);
            if ($columnCount > 1) {
                $sheet->mergeCells("A{$currentRow}:{$lastColumn}{$currentRow}");
            }
            $sheet->getStyle("A{$currentRow}:{$lastColumn}{$currentRow}")->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
            ]);
            $currentRow++;
        } else {
            foreach ($rows as $row) {
                foreach ($headers as $colIndex => $unusedHeader) {
                    $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                    $cell = "{$colLetter}{$currentRow}";
                    $value = $row[$colIndex] ?? '';

                    $this->writeTypedCell($sheet, $cell, $value, $colIndex, $currencyColumns, $numericColumns);
                }
                $currentRow++;
            }

            $dataEndRow = $currentRow - 1;
            $sheet->getStyle("A{$dataStartRow}:{$lastColumn}{$dataEndRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E2E8F0'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        if ($totalRow !== null) {
            foreach ($headers as $colIndex => $unusedHeader) {
                $colLetter = Coordinate::stringFromColumnIndex($colIndex + 1);
                $cell = "{$colLetter}{$currentRow}";
                $value = $totalRow[$colIndex] ?? '';

                $this->writeTypedCell($sheet, $cell, $value, $colIndex, $currencyColumns, $numericColumns);
            }

            $sheet->getStyle("A{$currentRow}:{$lastColumn}{$currentRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 10,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E6F1F2'],
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '94A3B8'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        for ($i = 1; $i <= $columnCount; $i++) {
            $colLetter = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        $sheet->freezePane('A'.($headerRow + 1));

        return response()->stream(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * Merender view Blade menjadi dokumen PDF dan langsung mengirimnya sebagai unduhan.
     *
     * @param  array<string, mixed>  $data
     */
    public function downloadPdf(
        string $filename,
        string $view,
        array $data,
        string $orientation = 'landscape',
    ): Response {
        if (! array_key_exists('approverName', $data)) {
            $rawApprover = request()->query('approver_name');
            $approverName = is_string($rawApprover) ? mb_substr(trim($rawApprover), 0, 100) : '';
            $data['approverName'] = $approverName !== '' ? $approverName : 'Guru Pembimbing / Administrator';
        }

        return Pdf::loadView($view, $data)
            ->setPaper('a4', $orientation)
            ->download($filename);
    }

    /**
     * Menulis nilai ke sel Excel dengan tipe yang tepat (string eksplisit untuk teks/ID agar aman & angka nol terjaga).
     *
     * @param  array<int, int>  $currencyColumns
     * @param  array<int, int>  $numericColumns
     */
    private function writeTypedCell(
        Worksheet $sheet,
        string $cell,
        string|int|float|null $value,
        int $colIndex,
        array $currencyColumns,
        array $numericColumns,
    ): void {
        if (in_array($colIndex, $currencyColumns, true) && $value !== null && $value !== '') {
            $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('"Rp "#,##0');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            return;
        }

        if (in_array($colIndex, $numericColumns, true) && $value !== null && $value !== '') {
            $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
            $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0');
            $sheet->getStyle($cell)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            return;
        }

        $textValue = $value === null || $value === '' ? '-' : (string) $value;
        $sheet->setCellValueExplicit($cell, $textValue, DataType::TYPE_STRING);
    }

    /**
     * Mengekspor laporan transaksi ke format Excel (.xlsx) atau PDF sesuai filter aktif.
     */
    public function exportTransactionsReport(Request $request, string $format): StreamedResponse|Response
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

        $metadata = $this->buildMetadata(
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

            return $this->downloadExcel(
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

        return $this->downloadPdf(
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
}
