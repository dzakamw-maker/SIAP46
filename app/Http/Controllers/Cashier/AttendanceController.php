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

class AttendanceController extends Controller
{
    public function __construct(
        private readonly CashierShiftService $shiftService,
    ) {}

    public function storeAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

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

        $quotaError = null;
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

        $message = $isFirstCheckIn
            ? 'Presensi masuk berhasil dicatat pada pukul '.$attendance->formattedCheckInTime().'!'
            : 'Catatan shift hari ini berhasil diperbarui!';

        return redirect()->route('kasir.dashboard')->with('success', $message);
    }

    public function checkoutAttendance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'student_note' => ['nullable', 'string', 'max:255'],
        ], [
            'student_note.max' => 'Catatan kehadiran maksimal 255 karakter.',
        ]);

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
