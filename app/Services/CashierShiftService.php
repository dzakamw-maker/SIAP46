<?php

namespace App\Services;

use App\Models\DailyRecap;
use App\Models\StaffAttendance;
use Illuminate\Http\RedirectResponse;

class CashierShiftService
{
    public function todayUserAttendance(): ?StaffAttendance
    {
        return StaffAttendance::whereDate('attendance_date', today())
            ->where('user_id', auth()->id())
            ->first();
    }

    public function hasActiveShiftToday(): bool
    {
        $attendance = $this->todayUserAttendance();

        return $attendance !== null && ! $attendance->hasCheckedOut();
    }

    public function resolveCheckoutEodBlockReason(?DailyRecap $recap, int $activeCashiersCount): ?string
    {
        if (! $recap || $recap->opening_bni_balance === null || $activeCashiersCount > 1) {
            return null;
        }

        if (! $recap->is_closed) {
            return 'Anda adalah kasir aktif terakhir hari ini. Kirim laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        if ($recap->needs_eod_update) {
            return 'Anda adalah kasir aktif terakhir hari ini dan laporan EOD berstatus Perlu Update EOD. Perbarui laporan EOD terlebih dahulu sebelum melakukan presensi pulang.';
        }

        return null;
    }

    public function guardActiveShift(string $errorKey = 'attendance'): ?RedirectResponse
    {
        $enforceGates = ! app()->runningUnitTests() || config('app.enforce_shift_gates', false);
        if (! $enforceGates) {
            return null;
        }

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
