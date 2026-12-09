<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model presensi shift harian kasir (jam masuk, jam pulang, dan durasi kerja).
 */
class StaffAttendance extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    /**
     * Kasir pemilik catatan presensi ini.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Cek apakah kasir sudah mencatat presensi pulang.
     */
    public function hasCheckedOut(): bool
    {
        return $this->checked_out_at !== null;
    }

    /**
     * Label zona waktu aktif aplikasi (WIB/WITA/WIT).
     */
    public static function timezoneLabel(): string
    {
        return match (config('app.timezone')) {
            'Asia/Jakarta' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => now()->format('T'),
        };
    }

    /**
     * Format jam masuk shift ke zona waktu aplikasi.
     */
    public function formattedCheckInTime(bool $withSuffix = true): string
    {
        return $this->formatShiftTime($this->checked_in_at, $withSuffix);
    }

    /**
     * Format jam pulang shift ke zona waktu aplikasi.
     */
    public function formattedCheckOutTime(bool $withSuffix = true): string
    {
        return $this->formatShiftTime($this->checked_out_at, $withSuffix);
    }

    /**
     * Nilai H:i untuk input HTML time pada jam masuk.
     */
    public function checkInInputValue(): string
    {
        return $this->formatInputTime($this->checked_in_at);
    }

    /**
     * Nilai H:i untuk input HTML time pada jam pulang.
     */
    public function checkOutInputValue(): string
    {
        return $this->formatInputTime($this->checked_out_at);
    }

    /**
     * Hitung dan format durasi shift dari jam masuk ke jam pulang.
     */
    public function formattedShiftDuration(): string
    {
        if (! $this->checked_in_at || ! $this->checked_out_at || $this->checked_out_at->lt($this->checked_in_at)) {
            return '-';
        }

        // Konversi selisih menit kerja menjadi format jam dan menit (mis. 4j 30m)
        $totalMinutes = (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($hours > 0) {
            return "{$hours}j {$minutes}m";
        }

        return "{$minutes}m";
    }

    private function formatShiftTime(?CarbonInterface $timestamp, bool $withSuffix): string
    {
        if ($timestamp === null) {
            return '-';
        }

        // Ubah zona waktu timestamp ke timezone aplikasi lalu format sebagai JJ:MM
        $formatted = $timestamp->timezone(config('app.timezone'))->format('H:i');

        return $withSuffix ? $formatted.' '.self::timezoneLabel() : $formatted;
    }

    private function formatInputTime(?CarbonInterface $timestamp): string
    {
        if ($timestamp === null) {
            return '';
        }

        // Format angka jam/menit tanpa label zona waktu untuk nilai input <input type="time">
        return $timestamp->timezone(config('app.timezone'))->format('H:i');
    }
}
