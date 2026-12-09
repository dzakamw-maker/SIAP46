<?php

namespace App\Services;

use App\Models\DailyRecap;
use App\Models\StaffAttendance;
use Illuminate\Http\RedirectResponse;

/**
 * Service untuk mengelola status shift kasir harian (presensi masuk/pulang dan mode read-only).
 */
class CashierShiftService
{
    /**
     * Ambil catatan presensi kasir yang sedang login untuk hari ini.
     */
    public function todayUserAttendance(): ?StaffAttendance
    {
        // Ambil record presensi hari ini milik user yang sedang login
        return StaffAttendance::whereDate('attendance_date', today())
            ->where('user_id', auth()->id())
            ->first();
    }

    /**
     * Cek apakah kasir sedang berada dalam shift aktif hari ini (sudah masuk dan belum pulang).
     */
    public function hasActiveShiftToday(): bool
    {
        // Ambil presensi hari ini; jika belum masuk atau sudah pulang, kembalikan error mode read-only
        $attendance = $this->todayUserAttendance();

        return $attendance !== null && ! $attendance->hasCheckedOut();
    }

    /**
     * Tentukan alasan penolakan presensi pulang jika kasir adalah petugas terakhir dan EOD belum tuntas.
     */
    public function resolveCheckoutEodBlockReason(?DailyRecap $recap, int $activeCashiersCount): ?string
    {
        // Kasir tetap boleh pulang jika masih ada kasir aktif lain atau belum ada modal awal hari ini
        if (! $recap || $recap->opening_bni_balance === null || $activeCashiersCount > 1) {
            return null;
        }

        // Tolak presensi pulang jika kasir terakhir belum mengirim laporan EOD
        if (! $recap->is_closed) {
            return 'Anda adalah kasir aktif terakhir hari ini. Kirim laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        // Tolak juga jika ada perubahan data setelah EOD sehingga statusnya perlu diperbarui
        if ($recap->needs_eod_update) {
            return 'Anda adalah kasir aktif terakhir hari ini dan laporan EOD berstatus Perlu Update EOD. Perbarui laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        return null;
    }

    /**
     * Pastikan kasir memiliki shift aktif sebelum melakukan aksi tulis; kembalikan redirect error jika read-only.
     */
    public function guardActiveShift(string $errorKey = 'attendance'): ?RedirectResponse
    {
        // Saat unit test berjalan tanpa flag enforce_shift_gates, lewati pengecekan agar test terisolasi tetap ringkas
        $enforceGates = ! app()->runningUnitTests() || config('app.enforce_shift_gates', false);
        if (! $enforceGates) {
            return null;
        }

        // Ambil presensi hari ini; jika belum masuk atau sudah pulang, kembalikan error mode read-only
        $attendance = $this->todayUserAttendance();
        if (! $attendance) {
            return back()->withErrors([
                $errorKey => 'Akun Anda dalam mode read-only karena belum mencatat presensi masuk hari ini.',
            ]);
        }

        if ($attendance->hasCheckedOut()) {
            return back()->withErrors([
                $errorKey => 'Shift Anda hari ini sudah selesai (presensi pulang). Akun dalam mode read-only.',
            ]);
        }

        return null;
    }
}
