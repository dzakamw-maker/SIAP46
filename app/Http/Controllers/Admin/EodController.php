<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BalanceMutation;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\StampDutyRecord;
use App\Models\Transaction;
use App\Services\ReportExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk memantau laporan tutup buku harian (EOD), melihat detail, ekspor, dan verifikasi guru.
 */
class EodController extends Controller
{
    /**
     * Tampilkan daftar rekap harian (EOD) atau layani data tabel AJAX.
     */
    public function eod(Request $request): View|JsonResponse
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $verificationStatus = $this->extractVerificationStatus($request);

        if ($request->ajax()) {
            $query = $this->buildEodQuery($verificationStatus, $dateRange);

            return DataTables::eloquent($query)
                ->addColumn('formatted_date', static fn (DailyRecap $recap): string => $recap->recap_date ? $recap->recap_date->format('d/m/Y') : '-')
                ->addColumn('cashier_info', static function (DailyRecap $recap): string {
                    $name = e($recap->recordedBy->full_name ?? 'Kasir Umum');
                    $cls = e($recap->recordedBy->class_group ?? '-');

                    return '<div class="font-medium text-gray-800 dark:text-zinc-100">'.$name.'</div>'
                        .'<div class="text-xs text-gray-400 dark:text-zinc-500">'.$cls.'</div>';
                })
                ->addColumn('bni_balance_label', static function (DailyRecap $recap): string {
                    if ($recap->is_closed) {
                        return 'Rp '.number_format((float) ($recap->bni_balance_remaining ?? 0), 0, ',', '.');
                    }
                    $audit = $recap->resolveExpectedAndDiscrepancy();

                    return 'Rp '.number_format((float) ($audit['system_bni_balance'] ?? 0), 0, ',', '.')
                        .'<div class="text-[11px] font-normal text-gray-400 dark:text-zinc-500">Estimasi Sistem</div>';
                })
                ->addColumn('cash_amount_label', static function (DailyRecap $recap): string {
                    if ($recap->is_closed) {
                        return 'Rp '.number_format((float) ($recap->cash_amount ?? 0), 0, ',', '.');
                    }
                    $audit = $recap->resolveExpectedAndDiscrepancy();

                    return 'Rp '.number_format((float) ($audit['system_cash_amount'] ?? 0), 0, ',', '.')
                        .'<div class="text-[11px] font-normal text-stone-400 dark:text-stone-500">Estimasi Sistem</div>';
                })
                ->addColumn('stamp_label', static function (DailyRecap $recap): string {
                    if ($recap->is_closed) {
                        return '<span class="bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-200 text-xs px-2.5 py-1 rounded-full font-medium">'.(int) ($recap->stamp_remaining_value ?? 0).' pcs</span>';
                    }
                    $audit = $recap->resolveExpectedAndDiscrepancy();

                    return '<span class="bg-ws-muted dark:bg-ws-dark-muted text-stone-700 dark:text-stone-200 text-xs px-2.5 py-1 rounded-full font-medium">'.(int) ($audit['system_stamp_count'] ?? 0).' pcs</span>'
                        .'<div class="text-[11px] text-stone-400 dark:text-stone-500 mt-0.5">Estimasi Sistem</div>';
                })
                ->addColumn('discrepancy_label', static function (DailyRecap $recap): string {
                    if (! $recap->is_closed) {
                        return '<span class="inline-flex items-center px-2 py-0.5 rounded-full bg-ws-muted dark:bg-ws-dark-muted text-stone-500 dark:text-stone-400 font-medium">Loket Aktif</span>';
                    }
                    $audit = $recap->resolveExpectedAndDiscrepancy();
                    if (! $audit['has_discrepancy']) {
                        return '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 font-semibold">Klop (Rp 0)</span>';
                    }

                    $parts = [];
                    $diffBni = $audit['diff_bni'];
                    $diffCash = $audit['diff_cash'];
                    $diffStamp = $audit['diff_stamp'];

                    if ($diffBni !== null && abs($diffBni) >= 0.01) {
                        $cls = $diffBni < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400';
                        $sign = $diffBni > 0 ? '+' : '-';
                        $parts[] = '<div class="'.$cls.' font-semibold">BNI: '.$sign.'Rp '.number_format(abs($diffBni), 0, ',', '.').'</div>';
                    }
                    if ($diffCash !== null && abs($diffCash) >= 0.01) {
                        $cls = $diffCash < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400';
                        $sign = $diffCash > 0 ? '+' : '-';
                        $parts[] = '<div class="'.$cls.' font-semibold">Kas: '.$sign.'Rp '.number_format(abs($diffCash), 0, ',', '.').'</div>';
                    }
                    if ($diffStamp !== null && $diffStamp !== 0) {
                        $cls = $diffStamp < 0 ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400';
                        $sign = $diffStamp > 0 ? '+' : '';
                        $parts[] = '<div class="'.$cls.' font-semibold">Mtr: '.$sign.$diffStamp.' pcs</div>';
                    }

                    return '<div class="space-y-0.5 font-mono text-[11px]">'.implode('', $parts).'</div>';
                })
                ->addColumn('notes_text', static fn (DailyRecap $recap): string => e($recap->notes ?? '-'))
                ->addColumn('status_badge', static function (DailyRecap $recap): string {
                    if ($recap->verified_by) {
                        return '<span class="inline-flex items-center text-xs font-medium bg-green-100 dark:bg-emerald-500/15 text-green-800 dark:text-emerald-300 px-2.5 py-1 rounded-full">Terverifikasi</span>'
                            .'<div class="text-xs text-stone-400 dark:text-stone-500 mt-0.5">oleh '.e($recap->verifiedBy->full_name ?? 'Guru').'</div>';
                    }
                    if ($recap->is_closed && $recap->needs_eod_update) {
                        $infoHtml = Blade::render(
                            '<x-eod-update-info :summary="$summary" align="right" />',
                            ['summary' => $recap->getPendingEodSummary()]
                        );

                        return '<span class="inline-flex items-center gap-1.5 text-xs font-medium bg-orange-100 dark:bg-orange-500/15 text-orange-800 dark:text-orange-300 px-2.5 py-1 rounded-full">Perlu Update EOD'.$infoHtml.'</span>';
                    }
                    if ($recap->is_closed) {
                        return '<span class="inline-flex items-center text-xs font-medium bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300 px-2.5 py-1 rounded-full">Menunggu Verifikasi</span>';
                    }

                    return '<span class="inline-flex items-center text-xs font-medium bg-ws-muted dark:bg-ws-dark-muted text-stone-600 dark:text-stone-300 px-2.5 py-1 rounded-full">Loket Aktif (Belum EOD)</span>';
                })
                ->addColumn('action', static function (DailyRecap $recap): string {
                    $detailBtn = '<button type="button" onclick="openDetailModal('.$recap->id.')" class="inline-flex items-center px-2.5 py-1.5 bg-ws-muted hover:bg-stone-200/80 dark:bg-ws-dark-muted dark:hover:bg-[#352c27] text-stone-700 dark:text-stone-200 text-xs font-medium rounded-lg transition-colors cursor-pointer">Detail</button>';

                    if ($recap->verified_by) {
                        $right = '<span class="text-xs text-stone-400 dark:text-stone-500 italic">Sudah Disetujui</span>';
                    } elseif ($recap->is_closed && $recap->needs_eod_update) {
                        $right = '<span class="text-xs text-[#FF5400] dark:text-orange-400 font-medium italic">Menunggu Update Kasir</span>';
                    } elseif ($recap->is_closed) {
                        $audit = $recap->resolveExpectedAndDiscrepancy();
                        $args = implode(', ', [
                            json_encode($recap->id),
                            json_encode($recap->recap_date?->format('d/m/Y') ?? '-'),
                            json_encode($recap->recordedBy->full_name ?? 'Kasir'),
                            json_encode((float) ($recap->bni_balance_remaining ?? 0)),
                            json_encode((float) ($audit['system_bni_balance'] ?? 0)),
                            json_encode($audit['diff_bni'] ?? 0),
                            json_encode((float) ($recap->cash_amount ?? 0)),
                            json_encode((float) ($audit['system_cash_amount'] ?? 0)),
                            json_encode($audit['diff_cash'] ?? 0),
                            json_encode((int) ($recap->stamp_remaining_value ?? 0)),
                            json_encode((int) ($audit['system_stamp_count'] ?? 0)),
                            json_encode($audit['diff_stamp'] ?? 0),
                        ]);
                        $right = '<button type="button" onclick=\''.e('openVerifyModal('.$args.')').'\' class="inline-flex items-center px-3 py-1.5 bg-bni-teal hover:bg-bni-teal-dark text-white text-xs font-medium rounded-lg transition-colors shadow-sm cursor-pointer">Verifikasi</button>';
                    } else {
                        $right = '<span class="text-xs text-stone-400 dark:text-stone-500 italic">Belum Tutup Shift</span>';
                    }

                    return '<div class="inline-flex items-center gap-1.5">'.$detailBtn.$right.'</div>';
                })
                ->rawColumns(['cashier_info', 'bni_balance_label', 'cash_amount_label', 'stamp_label', 'discrepancy_label', 'status_badge', 'action'])
                ->toJson();
        }

        $totalRecaps = $this->buildEodQuery($verificationStatus, $dateRange)->count();

        $stampSellingPrice = Setting::getInt(Setting::STAMP_SELLING_PRICE, 11000);
        $stampCostPrice = Setting::getInt(Setting::STAMP_COST_PRICE, 10000);

        return view('admin.eod', [
            'totalRecaps' => $totalRecaps,
            'stampSellingPrice' => $stampSellingPrice,
            'stampCostPrice' => $stampCostPrice,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'verificationStatus' => $verificationStatus,
        ]);
    }

    /**
     * Ambil rincian lengkap rekap harian (transaksi, mutasi, dan selisih saldo) dalam format JSON untuk modal detail.
     */
    public function eodDetail(DailyRecap $dailyRecap): JsonResponse
    {
        $dailyRecap->loadMissing(['openedBy', 'openingVerifiedBy', 'recordedBy', 'verifiedBy']);
        $audit = $dailyRecap->resolveExpectedAndDiscrepancy();
        $date = $dailyRecap->recap_date ?? today();

        $transactions = Transaction::with(['transactionType', 'cashier', 'customer'])
            ->whereDate('transaction_date', $date)
            ->orderBy('id')
            ->get();

        $mutations = BalanceMutation::with('user')
            ->whereDate('mutation_date', $date)
            ->orderBy('id')
            ->get();

        $stamps = StampDutyRecord::with('cashier')
            ->whereDate('record_date', $date)
            ->orderBy('id')
            ->get();

        $onDutyCashiers = StaffAttendance::with('user')
            ->whereDate('attendance_date', $date)
            ->orderBy('id')
            ->get()
            ->unique('user_id')
            ->map(static fn (StaffAttendance $attendance): array => [
                'full_name' => $attendance->user?->full_name ?? 'Kasir',
                'class_group' => $attendance->user?->class_group,
            ])
            ->values();

        return response()->json([
            'recap' => [
                'id' => $dailyRecap->id,
                'recap_date' => $dailyRecap->recap_date?->format('d/m/Y') ?? '-',
                'is_closed' => (bool) $dailyRecap->is_closed,
                'needs_eod_update' => (bool) $dailyRecap->needs_eod_update,
                'is_verified' => $dailyRecap->verified_by !== null,
                'opening_bni_balance' => $dailyRecap->opening_bni_balance !== null ? (float) $dailyRecap->opening_bni_balance : null,
                'opening_cash_balance' => $dailyRecap->opening_cash_balance !== null ? (float) $dailyRecap->opening_cash_balance : null,
                'actual_bni_balance' => $dailyRecap->bni_balance_remaining !== null ? (float) $dailyRecap->bni_balance_remaining : null,
                'actual_cash_amount' => $dailyRecap->cash_amount !== null ? (float) $dailyRecap->cash_amount : null,
                'actual_stamp_count' => $dailyRecap->stamp_remaining_value !== null ? (int) $dailyRecap->stamp_remaining_value : null,
                'opened_by' => $dailyRecap->openedBy?->full_name,
                'opening_verified' => $dailyRecap->isOpeningVerified(),
                'opening_verified_by' => $dailyRecap->openingVerifiedBy?->full_name,
                'opening_verified_at' => $dailyRecap->opening_verified_at?->format('d/m/Y H:i'),
                'opening_verification_note' => $dailyRecap->opening_verification_note,
                'recorded_by' => $dailyRecap->recordedBy?->full_name,
                'recorded_class' => $dailyRecap->recordedBy?->class_group,
                'verified_by' => $dailyRecap->verifiedBy?->full_name,
                'notes' => $dailyRecap->notes,
            ],
            'audit' => $audit,
            'pending_eod_summary' => $dailyRecap->getPendingEodSummary(),
            'summary' => [
                'transaction_count' => $transactions->count(),
                'total_amount' => (float) $transactions->sum('amount'),
                'total_admin_fee' => (float) $transactions->sum('admin_fee'),
                'total_payment' => (float) $transactions->sum('total_payment'),
                'mutation_count' => $mutations->count(),
                'stamp_record_count' => $stamps->count(),
            ],
            'transactions' => $transactions->map(static fn (Transaction $tx): array => [
                'id' => $tx->id,
                'time' => $tx->created_at?->format('H:i') ?? '-',
                'service_name' => $tx->transactionType?->name ?? 'Layanan',
                'customer_name' => $tx->customer_name ?? $tx->customer?->name ?? 'Umum',
                'cashier_name' => $tx->cashier?->full_name ?? '-',
                'amount' => (float) $tx->amount,
                'admin_fee' => (float) $tx->admin_fee,
                'total_payment' => (float) $tx->total_payment,
                'notes' => $tx->notes,
            ])->values(),
            'mutations' => $mutations->map(static fn (BalanceMutation $mutation): array => [
                'id' => $mutation->id,
                'time' => $mutation->created_at?->format('H:i') ?? '-',
                'type_label' => BalanceMutation::TYPES[$mutation->type]['label'] ?? $mutation->type,
                'amount' => (float) $mutation->amount,
                'bni_delta' => (float) $mutation->bni_delta,
                'cash_delta' => (float) $mutation->cash_delta,
                'user_name' => $mutation->user?->full_name ?? '-',
                'notes' => $mutation->notes,
            ])->values(),
            'stamps' => $stamps->map(static fn (StampDutyRecord $stamp): array => [
                'id' => $stamp->id,
                'time' => $stamp->created_at?->format('H:i') ?? '-',
                'quantity_purchased' => (int) $stamp->quantity_purchased,
                'quantity_sold' => (int) $stamp->quantity_sold,
                'remaining_stock' => (int) $stamp->remaining_stock,
                'amount' => (float) $stamp->amount,
                'cashier_name' => $stamp->cashier?->full_name ?? '-',
                'notes' => $stamp->notes,
            ])->values(),
            'on_duty_cashiers' => $onDutyCashiers,
        ]);
    }

    /**
     * Ekspor daftar rekap harian (EOD) ke format Excel atau PDF sesuai filter aktif.
     */
    public function exportEod(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $verificationStatus = $this->extractVerificationStatus($request);

        $recaps = $this->buildEodQuery($verificationStatus, $dateRange)->get();

        $eodAudits = [];
        foreach ($recaps as $recap) {
            $eodAudits[$recap->id] = $recap->resolveExpectedAndDiscrepancy();
        }

        $verifiedCount = $recaps->filter(fn (DailyRecap $recap) => $recap->verified_by !== null)->count();
        $pendingCount = $recaps->filter(fn (DailyRecap $recap) => $recap->is_closed && $recap->verified_by === null)->count();
        $latestRecap = $recaps->first();

        $filterNotes = [];
        if ($verificationStatus === 'verified') {
            $filterNotes[] = 'Status: Terverifikasi';
        } elseif ($verificationStatus === 'pending') {
            $filterNotes[] = 'Status: Menunggu Verifikasi';
        }

        $metadata = $exporter->buildMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $recaps->count().' hari rekap',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Dibuka Oleh',
                'Saldo Awal BNI',
                'Kasir EOD',
                'Saldo BNI Aktual',
                'Selisih BNI',
                'Uang Kas Fisik',
                'Selisih Kas',
                'Sisa Materai (pcs)',
                'Selisih Materai (pcs)',
                'Total Valuasi',
                'Status',
                'Verifikator',
                'Catatan',
            ];

            $rows = $recaps->values()->map(static function (DailyRecap $recap, int $index) use ($eodAudits): array {
                $audit = $eodAudits[$recap->id];

                return [
                    $index + 1,
                    $recap->recap_date?->format('d/m/Y') ?? '-',
                    $recap->openedBy?->full_name ?? '-',
                    $recap->opening_bni_balance !== null ? (float) $recap->opening_bni_balance : null,
                    $recap->recordedBy?->full_name ?? ($recap->is_closed ? 'Kasir Umum' : '-'),
                    $recap->is_closed
                        ? ($recap->bni_balance_remaining !== null ? (float) $recap->bni_balance_remaining : null)
                        : (float) $audit['system_bni_balance'],
                    $audit['diff_bni'],
                    $recap->is_closed
                        ? ($recap->cash_amount !== null ? (float) $recap->cash_amount : null)
                        : (float) $audit['system_cash_amount'],
                    $audit['diff_cash'],
                    $recap->is_closed
                        ? ($recap->stamp_remaining_value !== null ? (int) $recap->stamp_remaining_value : null)
                        : (int) $audit['system_stamp_count'],
                    $audit['diff_stamp'],
                    $recap->total !== null ? (float) $recap->total : null,
                    $recap->verified_by
                        ? 'Terverifikasi'
                        : ($recap->is_closed
                            ? ($recap->needs_eod_update ? 'Perlu Update EOD' : 'Menunggu Verifikasi')
                            : 'Loket Aktif (Belum EOD)'),
                    $recap->verifiedBy?->full_name ?? '-',
                    $recap->notes ?? '-',
                ];
            })->all();

            $totalRow = [
                'RINGKASAN',
                $recaps->count().' Hari',
                'Terverifikasi: '.$verifiedCount,
                null,
                'Menunggu: '.$pendingCount,
                $latestRecap?->bni_balance_remaining !== null ? (float) $latestRecap->bni_balance_remaining : null,
                null,
                $latestRecap?->cash_amount !== null ? (float) $latestRecap->cash_amount : null,
                null,
                null,
                null,
                null,
                '',
                '',
                'Saldo BNI & Kas pada ringkasan adalah posisi tanggal terbaru.',
            ];

            return $exporter->downloadExcel(
                "rekap_harian_eod_{$dateSlug}.xlsx",
                'Laporan Rekap Harian (EOD) — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [3, 5, 6, 7, 8, 11],
                [0, 9, 10],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "rekap_harian_eod_{$dateSlug}.pdf",
            'admin.exports.eod-pdf',
            [
                'reportTitle' => 'Laporan Rekonsiliasi Harian (End of Day)',
                'metadata' => $metadata,
                'recaps' => $recaps,
                'eodAudits' => $eodAudits,
                'summary' => [
                    'count' => $recaps->count(),
                    'verified_count' => $verifiedCount,
                    'pending_count' => $pendingCount,
                    'latest_bni_balance' => (float) ($latestRecap?->bni_balance_remaining ?? 0),
                    'latest_cash_amount' => (float) ($latestRecap?->cash_amount ?? 0),
                ],
            ],
            'landscape',
        );
    }

    /**
     * Verifikasi dan kunci permanen laporan EOD setelah kasir menutup shift dan tidak ada perubahan tertunda.
     */
    public function verifyEod(Request $request, DailyRecap $dailyRecap): RedirectResponse
    {
        // Pastikan EOD sudah ditutup kasir, belum diverifikasi sebelumnya, dan tidak ada perubahan tertunda
        if (! $dailyRecap->is_closed) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' belum dapat diverifikasi karena kasir belum mengirim laporan tutup shift (EOD).',
            ]);
        }

        if ($dailyRecap->verified_by !== null) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' sudah diverifikasi sebelumnya.',
            ]);
        }

        if ($dailyRecap->needs_eod_update) {
            return back()->withErrors([
                'eod' => 'Laporan EOD tanggal '.$dailyRecap->recap_date->format('d/m/Y').' perlu diperbarui oleh kasir terlebih dahulu karena ada transaksi atau perubahan data setelah EOD terakhir dikirim.',
            ]);
        }

        // Simpan ID guru verifikator serta gabungkan catatan guru ke catatan EOD jika diisi
        $dailyRecap->update([
            'verified_by' => auth()->id(),
            'notes' => $request->filled('teacher_note')
                ? ($dailyRecap->notes ? $dailyRecap->notes.' | Catatan Guru: '.$request->teacher_note : 'Catatan Guru: '.$request->teacher_note)
                : $dailyRecap->notes,
        ]);

        return back()->with('success', 'Laporan Rekap Harian tanggal '.$dailyRecap->recap_date->format('d/m/Y').' berhasil diverifikasi!');
    }

    /**
     * Validasi (dan opsional koreksi) modal awal loket serta presensi kasir pembuka oleh Admin.
     */
    public function verifyOpening(Request $request, DailyRecap $dailyRecap): RedirectResponse
    {
        if ($dailyRecap->opening_bni_balance === null) {
            return back()->withErrors([
                'opening' => 'Modal awal untuk tanggal '.$dailyRecap->recap_date->format('d/m/Y').' belum diinput oleh kasir.',
            ]);
        }

        if ($dailyRecap->verified_by !== null) {
            return back()->withErrors([
                'opening' => 'Rekap tanggal '.$dailyRecap->recap_date->format('d/m/Y').' sudah terkunci karena EOD telah diverifikasi.',
            ]);
        }

        $validated = $request->validate([
            'opening_bni_balance' => ['required', 'numeric', 'min:0'],
            'opening_cash_balance' => ['required', 'numeric', 'min:0'],
            'opening_verification_note' => ['nullable', 'string', 'max:255'],
            'attendance_teacher_note' => ['nullable', 'string', 'max:255'],
        ], [
            'opening_bni_balance.required' => 'Nominal saldo awal BNI wajib diisi.',
            'opening_bni_balance.numeric' => 'Nominal saldo awal BNI harus berupa angka valid.',
            'opening_bni_balance.min' => 'Nominal saldo awal BNI tidak boleh negatif.',
            'opening_cash_balance.required' => 'Nominal saldo awal kas fisik wajib diisi.',
            'opening_cash_balance.numeric' => 'Nominal saldo awal kas fisik harus berupa angka valid.',
            'opening_cash_balance.min' => 'Nominal saldo awal kas fisik tidak boleh negatif.',
            'opening_verification_note.max' => 'Catatan validasi maksimal 255 karakter.',
            'attendance_teacher_note.max' => 'Catatan presensi guru maksimal 255 karakter.',
        ]);

        $newBni = (float) $validated['opening_bni_balance'];
        $newCash = (float) $validated['opening_cash_balance'];
        $oldBni = (float) $dailyRecap->opening_bni_balance;
        $oldCash = (float) ($dailyRecap->opening_cash_balance ?? 0);
        $hasNominalChange = abs($newBni - $oldBni) >= 0.01 || abs($newCash - $oldCash) >= 0.01;
        $note = trim((string) ($validated['opening_verification_note'] ?? ''));

        DB::transaction(function () use ($dailyRecap, $validated, $newBni, $newCash, $hasNominalChange, $note, $request): void {
            $updateData = [
                'opening_bni_balance' => $newBni,
                'opening_cash_balance' => $newCash,
                'opening_verified_by' => auth()->id(),
                'opening_verified_at' => now(),
                'opening_verification_note' => $note !== '' ? $note : null,
            ];

            if (! $dailyRecap->is_closed) {
                $updateData['bni_balance_remaining'] = $newBni;
                $updateData['cash_amount'] = $newCash;
            }

            $dailyRecap->update($updateData);

            if ($dailyRecap->is_closed && $hasNominalChange) {
                DailyRecap::markNeedsEodUpdateForDate($dailyRecap->recap_date, [
                    'action' => 'opening_adjusted',
                    'title' => 'Koreksi Modal Awal oleh Admin',
                    'detail' => 'BNI Awal: Rp '.number_format($newBni, 0, ',', '.').' | Kas Awal: Rp '.number_format($newCash, 0, ',', '.'),
                    'actor' => auth()->user()?->full_name ?? 'Admin',
                ]);
            }

            if ($dailyRecap->opened_by !== null && $request->has('attendance_teacher_note')) {
                $attendance = StaffAttendance::whereDate('attendance_date', $dailyRecap->recap_date)
                    ->where('user_id', $dailyRecap->opened_by)
                    ->first();

                if ($attendance) {
                    $teacherNote = trim((string) ($validated['attendance_teacher_note'] ?? ''));
                    $attendance->update([
                        'teacher_note' => $teacherNote !== '' ? $teacherNote : null,
                    ]);
                }
            }
        });

        $message = $hasNominalChange
            ? 'Modal awal tanggal '.$dailyRecap->recap_date->format('d/m/Y').' berhasil dikoreksi dan divalidasi!'
            : 'Data kasir awal tanggal '.$dailyRecap->recap_date->format('d/m/Y').' berhasil divalidasi!';

        return back()->with('success', $message);
    }

    /**
     * Ambil filter status verifikasi EOD ('verified', 'pending', atau semua).
     */
    private function extractVerificationStatus(Request $request): string
    {
        // Terima hanya nilai status 'verified' atau 'pending', selain itu anggap tampilkan semua
        $status = (string) $request->query('verification_status', '');

        return in_array($status, ['verified', 'pending'], true) ? $status : '';
    }

    /**
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildEodQuery(string $verificationStatus, array $dateRange): Builder
    {
        // Filter rekap EOD berdasarkan rentang tanggal dan status verifikasi
        return DailyRecap::with(['openedBy', 'recordedBy', 'verifiedBy'])
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('recap_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('recap_date', '<=', $dateRange['end_date']))
            ->when($verificationStatus === 'verified', fn (Builder $q) => $q->whereNotNull('verified_by'))
            ->when($verificationStatus === 'pending', fn (Builder $q) => $q->where('is_closed', true)->whereNull('verified_by'))
            ->orderByDesc('recap_date')
            ->orderByDesc('id');
    }
}
