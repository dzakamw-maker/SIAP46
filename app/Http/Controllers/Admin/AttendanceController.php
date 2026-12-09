<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Models\Transaction;
use App\Models\User;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Controller Admin untuk mengelola presensi kasir, kuota kasir aktif harian, dan ekspor laporan absensi.
 */
class AttendanceController extends Controller
{
    /**
     * Tampilkan daftar presensi kasir atau layani data tabel AJAX beserta pengaturan kuota harian.
     */
    public function attendance(Request $request): View|JsonResponse
    {
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = $this->extractAttendanceFilters($request);

        // Layani permintaan server-side DataTables jika dipanggil lewat AJAX
        if ($request->ajax()) {
            $query = $this->buildAttendanceQuery($filters, $dateRange);

            return DataTables::eloquent($query)
                ->addColumn('formatted_date', static fn (StaffAttendance $att): string => Carbon::parse($att->attendance_date)->format('d/m/Y'))
                ->addColumn('staff_name', static fn (StaffAttendance $att): string => e($att->user?->full_name ?? '-'))
                ->addColumn('class_group', static fn (StaffAttendance $att): string => e($att->user?->class_group ?? '-'))
                ->addColumn('check_in', static fn (StaffAttendance $att): string => e($att->formattedCheckInTime()))
                ->addColumn('check_out', static fn (StaffAttendance $att): string => e($att->formattedCheckOutTime()))
                ->addColumn('duration', static fn (StaffAttendance $att): string => e($att->formattedShiftDuration()))
                ->addColumn('student_note_text', static fn (StaffAttendance $att): string => e($att->student_note ?? '-'))
                ->addColumn('teacher_note_text', static fn (StaffAttendance $att): string => e($att->teacher_note ?? '-'))
                ->addColumn('action', static function (StaffAttendance $att): string {
                    $args = implode(', ', [
                        json_encode($att->id),
                        json_encode($att->user?->full_name ?? '-'),
                        json_encode(Carbon::parse($att->attendance_date)->format('d/m/Y')),
                        json_encode($att->checkInInputValue()),
                        json_encode($att->checkOutInputValue()),
                        json_encode($att->student_note ?? ''),
                        json_encode($att->teacher_note ?? ''),
                    ]);

                    return '<button type="button" onclick=\''.e('openAttendanceModal('.$args.')').'\' class="text-teal-600 dark:text-teal-400 hover:underline font-medium cursor-pointer">Edit Presensi</button>';
                })
                ->rawColumns(['action'])
                ->toJson();
        }

        $totalAttendances = $this->buildAttendanceQuery($filters, $dateRange)->count();

        $cashiers = User::orderBy('full_name')->get(['id', 'full_name', 'class_group']);
        $maxCashiersCount = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));

        return view('admin.attendance', [
            'totalAttendances' => $totalAttendances,
            'cashiers' => $cashiers,
            'maxCashiersCount' => $maxCashiersCount,
            'startDate' => $dateRange['start_date'],
            'endDate' => $dateRange['end_date'],
            'selectedCashierId' => $filters['cashier_id'],
            'search' => $filters['search'],
        ]);
    }

    /**
     * Perbarui batas maksimal kasir yang dapat bertugas bersamaan dalam satu hari.
     */
    public function updateCashierQuota(Request $request): RedirectResponse
    {
        // Validasi kuota maksimal kasir (1 s.d. 20) lalu simpan ke tabel settings
        $validated = $request->validate([
            'max_daily_cashiers' => ['required', 'integer', 'min:1', 'max:20'],
        ], [
            'max_daily_cashiers.required' => 'Target jumlah kasir harian wajib diisi.',
            'max_daily_cashiers.integer' => 'Target kasir harian harus berupa angka bulat.',
            'max_daily_cashiers.min' => 'Target kasir harian minimal 1 siswa.',
            'max_daily_cashiers.max' => 'Target kasir harian maksimal 20 siswa.',
        ]);

        Setting::setValue(Setting::MAX_DAILY_CASHIERS, (string) $validated['max_daily_cashiers']);

        return redirect()->route('admin.attendance')
            ->with('success', 'Target kasir harian berhasil diperbarui menjadi '.$validated['max_daily_cashiers'].' siswa.');
    }

    /**
     * Ekspor laporan presensi kasir ke format Excel atau PDF sesuai filter aktif.
     */
    public function exportAttendance(Request $request, string $format, ReportExportService $exporter): StreamedResponse|Response
    {
        // Susun ringkasan statistik dan kirim data presensi ke exporter Excel/PDF
        $dateRange = Transaction::extractReportDateRange($request);
        $filters = $this->extractAttendanceFilters($request);

        $attendances = $this->buildAttendanceQuery($filters, $dateRange)->get();

        $uniqueStaffCount = $attendances->pluck('user_id')->filter()->unique()->count();
        $evaluatedCount = $attendances->filter(fn (StaffAttendance $att) => filled($att->teacher_note))->count();
        $checkedOutCount = $attendances->filter(fn (StaffAttendance $att) => $att->hasCheckedOut())->count();

        $filterNotes = [];
        if ($filters['cashier_id'] !== null) {
            $cashierName = User::where('id', $filters['cashier_id'])->value('full_name');
            if ($cashierName) {
                $filterNotes[] = 'Petugas: '.$cashierName;
            }
        }
        if ($filters['search'] !== '') {
            $filterNotes[] = 'Cari: "'.$filters['search'].'"';
        }

        $metadata = $exporter->buildMetadata(
            $dateRange['period_label'],
            $filterNotes,
            $attendances->count().' presensi',
        );

        $dateSlug = now()->format('Y-m-d_His');

        if ($format === 'excel') {
            $headers = [
                'No',
                'Tanggal',
                'Nama Petugas / Kasir',
                'NIS',
                'Kelas',
                'Jam Masuk',
                'Jam Pulang',
                'Durasi Shift',
                'Catatan Siswa',
                'Catatan Guru',
            ];

            $rows = $attendances->values()->map(static function (StaffAttendance $att, int $index): array {
                return [
                    $index + 1,
                    $att->attendance_date?->format('d/m/Y') ?? '-',
                    $att->user?->full_name ?? '-',
                    $att->user?->student_number ?? '-',
                    $att->user?->class_group ?? '-',
                    $att->formattedCheckInTime(),
                    $att->formattedCheckOutTime(),
                    $att->formattedShiftDuration(),
                    $att->student_note ?? '-',
                    $att->teacher_note ?? '-',
                ];
            })->all();

            $totalRow = [
                'RINGKASAN',
                $attendances->count().' Presensi',
                'Petugas Unik: '.$uniqueStaffCount,
                '',
                '',
                '',
                'Selesai Shift: '.$checkedOutCount,
                '',
                'Dinilai Guru: '.$evaluatedCount,
                '',
            ];

            return $exporter->downloadExcel(
                "rekap_presensi_{$dateSlug}.xlsx",
                'Rekap Presensi Kasir — SIAP46 Agen BNI 46 Sekolah',
                $metadata,
                $headers,
                $rows,
                [],
                [0],
                $totalRow,
            );
        }

        return $exporter->downloadPdf(
            "rekap_presensi_{$dateSlug}.pdf",
            'admin.exports.attendance-pdf',
            [
                'reportTitle' => 'Laporan Rekap Presensi Kasir',
                'metadata' => $metadata,
                'attendances' => $attendances,
                'summary' => [
                    'count' => $attendances->count(),
                    'unique_staff' => $uniqueStaffCount,
                    'evaluated_count' => $evaluatedCount,
                    'checked_out_count' => $checkedOutCount,
                ],
            ],
            'landscape',
        );
    }

    /**
     * Koreksi jam masuk, jam pulang, serta catatan siswa/guru pada data presensi tertentu.
     */
    public function updateAttendance(Request $request, StaffAttendance $attendance): RedirectResponse
    {
        // Validasi kuota maksimal kasir (1 s.d. 20) lalu simpan ke tabel settings
        $validated = $request->validate([
            'checked_in_time' => ['nullable', 'date_format:H:i'],
            'checked_out_time' => ['nullable', 'date_format:H:i'],
            'student_note' => ['nullable', 'string', 'max:255'],
            'teacher_note' => ['nullable', 'string', 'max:255'],
        ], [
            'checked_in_time.date_format' => 'Format jam masuk harus JJ:MM (contoh 07:30).',
            'checked_out_time.date_format' => 'Format jam pulang harus JJ:MM (contoh 12:30).',
            'student_note.max' => 'Catatan siswa maksimal 255 karakter.',
            'teacher_note.max' => 'Catatan guru maksimal 255 karakter.',
        ]);

        // Konversi input jam masuk/pulang (H:i) sesuai zona waktu aplikasi lalu validasi urutannya
        $dateStr = $attendance->attendance_date?->format('Y-m-d') ?? today()->format('Y-m-d');
        $timezone = config('app.timezone');

        $checkedInAt = $attendance->checked_in_at;
        if ($request->exists('checked_in_time')) {
            $checkedInAt = filled($validated['checked_in_time'] ?? null)
                ? Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['checked_in_time'], $timezone)
                : null;
        }

        $checkedOutAt = $attendance->checked_out_at;
        if ($request->exists('checked_out_time')) {
            $checkedOutAt = filled($validated['checked_out_time'] ?? null)
                ? Carbon::createFromFormat('Y-m-d H:i', $dateStr.' '.$validated['checked_out_time'], $timezone)
                : null;
        }

        if ($checkedOutAt !== null && $checkedInAt === null) {
            return back()->withErrors([
                'checked_out_time' => 'Jam masuk harus diisi terlebih dahulu sebelum mengisi jam pulang.',
            ]);
        }

        if ($checkedInAt !== null && $checkedOutAt !== null && $checkedOutAt->lt($checkedInAt)) {
            return back()->withErrors([
                'checked_out_time' => 'Jam pulang tidak boleh lebih awal dari jam masuk.',
            ]);
        }

        // Simpan perubahan jam masuk/pulang dan catatan ke database
        $attendance->update([
            'checked_in_at' => $checkedInAt,
            'checked_out_at' => $checkedOutAt,
            'student_note' => filled($validated['student_note'] ?? null) ? trim($validated['student_note']) : null,
            'teacher_note' => filled($validated['teacher_note'] ?? null) ? trim($validated['teacher_note']) : null,
        ]);

        return back()->with('success', 'Data presensi '.$attendance->user?->full_name.' berhasil diperbarui!');
    }

    /**
     * @return array{cashier_id: ?int, search: string}
     */
    private function extractAttendanceFilters(Request $request): array
    {
        return [
            'cashier_id' => $request->filled('cashier_id') ? (int) $request->query('cashier_id') : null,
            'search' => trim((string) $request->query('search', '')),
        ];
    }

    /**
     * @param  array{cashier_id: ?int, search: string}  $filters
     * @param  array{start_date: ?string, end_date: ?string, period_label: string}  $dateRange
     */
    private function buildAttendanceQuery(array $filters, array $dateRange): Builder
    {
        return StaffAttendance::with('user')
            ->when($dateRange['start_date'] !== null, fn (Builder $q) => $q->whereDate('attendance_date', '>=', $dateRange['start_date']))
            ->when($dateRange['end_date'] !== null, fn (Builder $q) => $q->whereDate('attendance_date', '<=', $dateRange['end_date']))
            ->when($filters['cashier_id'] !== null, fn (Builder $q) => $q->where('user_id', $filters['cashier_id']))
            ->when($filters['search'] !== '', function (Builder $q) use ($filters): void {
                $search = $filters['search'];
                $q->whereHas('user', function (Builder $uq) use ($search): void {
                    $uq->where('full_name', 'like', "%{$search}%")
                        ->orWhere('class_group', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('attendance_date')
            ->orderByDesc('id');
    }
}
