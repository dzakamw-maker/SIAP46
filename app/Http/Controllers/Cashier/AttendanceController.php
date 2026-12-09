<?php

namespace App\Http\Controllers\Cashier;

use App\Http\Controllers\Controller;
use App\Models\DailyRecap;
use App\Models\Setting;
use App\Models\StaffAttendance;
use App\Services\CashierShiftService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller untuk menangani presensi masuk dan pulang shift kasir harian.
 */
class AttendanceController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
    ) {}

    /**
     * Catat presensi masuk kasir atau perbarui catatan shift jika sudah masuk.
     */
    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

        // Pastikan kasir belum menutup shift hari ini dan loket belum dikunci oleh EOD terverifikasi
        $existing = $this->shiftService->todayUserAttendance();

        if ($existing && $existing->hasCheckedOut()) {
            return back()->withErrors([
                'student_note' => 'Shift Anda hari ini sudah selesai. Hubungi Guru Pembimbing jika perlu mengubah catatan presensi.',
            ]);
        }

        $rawNote = trim((string) ($validated['student_note'] ?? ''));
        $note = $rawNote !== '' ? $rawNote : null;
        $isFirstCheckIn = $existing === null;

        if ($isFirstCheckIn && DailyRecap::isLockedForDate(today())) {
            return back()->withErrors([
                'student_note' => 'Presensi masuk ditutup karena laporan EOD hari ini sudah diverifikasi oleh Guru dan loket telah terkunci.',
            ]);
        }

        // Kunci penghitungan kasir aktif agar kuota maksimal harian tidak terlampaui secara bersamaan
        $quotaError = null;
        // Jika ini presensi masuk pertama hari ini, cek kuota maksimal kasir aktif
        $attendance = DB::transaction(function () use ($existing, $isFirstCheckIn, $note, &$quotaError): ?StaffAttendance {
            if ($isFirstCheckIn) {
                $maxDailyCashiers = max(1, Setting::getInt(Setting::MAX_DAILY_CASHIERS, 3));
                $activeCashiersCount = StaffAttendance::whereDate('attendance_date', today())
                    ->whereNull('checked_out_at')
                    ->lockForUpdate()
                    ->count();

                if ($activeCashiersCount >= $maxDailyCashiers) {
                    $quotaError = "Kuota kasir yang sedang bertugas saat ini sudah penuh ({$activeCashiersCount}/{$maxDailyCashiers} siswa). Tunggu kasir lain presensi pulang atau hubungi Guru Pembimbing.";

                    return null;
                }
            }

            return StaffAttendance::updateOrCreate(
                [
                    'attendance_date' => today(),
                    'user_id' => auth()->id(),
                ],
                [
                    'checked_in_at' => $existing?->checked_in_at ?? now(),
                    'student_note' => $note,
                ]
            );
        });

        if ($quotaError !== null || ! $attendance) {
            return back()->withErrors([
                'student_note' => $quotaError ?? 'Kuota kasir aktif saat ini sudah penuh.',
            ]);
        }

        // Kembalikan pesan sukses sesuai apakah ini presensi masuk baru atau sekadar pembaruan catatan
        $message = $isFirstCheckIn
            ? 'Presensi masuk berhasil dicatat pada pukul '.$attendance->formattedCheckInTime().'!'
            : 'Catatan shift hari ini berhasil diperbarui!';

        return redirect()->route('kasir.dashboard')->with('success', $message);
    }

    /**
     * Catat presensi pulang kasir setelah memastikan aturan EOD untuk kasir terakhir terpenuhi.
     */
    public function checkoutAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

        // Validasi presensi masuk, status sudah pulang, serta aturan EOD untuk kasir terakhir
        $attendance = null;
        $alreadyCheckedOut = false;
        $blockedReason = null;

        DB::transaction(function () use ($request, $validated, &$attendance, &$alreadyCheckedOut, &$blockedReason): void {
            $activeAttendances = StaffAttendance::whereDate('attendance_date', today())
                ->whereNull('checked_out_at')
                ->lockForUpdate()
                ->get();

            $attendance = $activeAttendances->firstWhere('user_id', auth()->id())
                ?? StaffAttendance::whereDate('attendance_date', today())
                    ->where('user_id', auth()->id())
                    ->first();

            // Kembalikan error jika belum presensi masuk, sudah pulang, atau masih diblokir EOD
        if (! $attendance) {
                return;
            }

            if ($attendance->hasCheckedOut()) {
                $alreadyCheckedOut = true;

                return;
            }

            $recap = DailyRecap::whereDate('recap_date', today())->first();
            $blockedReason = $this->shiftService->resolveCheckoutEodBlockReason($recap, $activeAttendances->count());

            if ($blockedReason !== null) {
                return;
            }

            $updates = [
                'checked_out_at' => now(),
            ];

            if ($request->exists('student_note')) {
                $rawNote = trim((string) ($validated['student_note'] ?? ''));
                $updates['student_note'] = $rawNote !== '' ? $rawNote : null;
            }

            $attendance->update($updates);
        });

        // Kembalikan error jika belum presensi masuk, sudah pulang, atau masih diblokir EOD
        if (! $attendance) {
            return back()->withErrors([
                'student_note' => 'Anda belum mencatat presensi masuk hari ini.',
            ]);
        }

        if ($alreadyCheckedOut) {
            return redirect()->route('kasir.dashboard')
                ->with('success', 'Presensi pulang hari ini sudah tercatat pada pukul '.$attendance->formattedCheckOutTime().'.');
        }

        if ($blockedReason !== null) {
            return back()->withErrors([
                'student_note' => $blockedReason,
            ]);
        }

        return redirect()->route('kasir.dashboard')->with(
            'success',
            'Presensi pulang berhasil dicatat pada pukul '.$attendance->formattedCheckOutTime().' (Durasi shift: '.$attendance->formattedShiftDuration().').'
        );
    }
}
