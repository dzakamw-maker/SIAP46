<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

/**
 * Model pengguna sistem (Admin dan Kasir) untuk autentikasi, otorisasi, dan riwayat aktivitas.
 */
#[Fillable(['role_id', 'full_name', 'student_number', 'class_group', 'username', 'password', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class, 'cashier_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(StaffAttendance::class, 'user_id');
    }

    public function stampDutyRecords(): HasMany
    {
        return $this->hasMany(StampDutyRecord::class, 'cashier_id');
    }

    public function balanceMutations(): HasMany
    {
        return $this->hasMany(BalanceMutation::class, 'user_id');
    }

    /**
     * Pasangan model dan kolom foreign-key user untuk cek histori operasional.
     *
     * @var array<class-string, string>
     */
    private const OPERATIONAL_HISTORY_COLUMNS = [
        Transaction::class => 'cashier_id',
        StaffAttendance::class => 'user_id',
        StampDutyRecord::class => 'cashier_id',
        BalanceMutation::class => 'user_id',
    ];

    /**
     * Mengecek apakah salah satu user dalam daftar memiliki histori operasional di sistem.
     *
     * @param  Collection<int, int>|array<int, int>  $userIds
     */
    public static function anyHasOperationalHistory(Collection|array $userIds): bool
    {
        // Normalisasi ID user agar unik dan bertipe integer sebelum dicek
        $ids = self::normalizeUserIds($userIds);
        if ($ids === []) {
            return false;
        }

        // Cek cepat di seluruh tabel operasional (transaksi, presensi, materai, mutasi, dan rekap EOD)
        foreach (self::OPERATIONAL_HISTORY_COLUMNS as $modelClass => $column) {
            if ($modelClass::whereIn($column, $ids)->exists()) {
                return true;
            }
        }

        return self::dailyRecapQueryForUsers($ids)->exists();
    }

    /**
     * Mengembalikan daftar ID user yang memiliki histori operasional di sistem.
     *
     * @param  Collection<int, int>|array<int, int>  $userIds
     * @return array<int, int>
     */
    public static function idsWithOperationalHistory(Collection|array $userIds): array
    {
        // Normalisasi ID user agar unik dan bertipe integer sebelum dicek
        $ids = self::normalizeUserIds($userIds);
        if ($ids === []) {
            return [];
        }

        // Kumpulkan semua ID user dari tabel operasional maupun kolom opened/recorded/verified di DailyRecap
        $matchedIds = collect();
        // Cek cepat di seluruh tabel operasional (transaksi, presensi, materai, mutasi, dan rekap EOD)
        foreach (self::OPERATIONAL_HISTORY_COLUMNS as $modelClass => $column) {
            $matchedIds = $matchedIds->merge(
                $modelClass::whereIn($column, $ids)->distinct()->pluck($column)
            );
        }

        $recapIds = self::dailyRecapQueryForUsers($ids)
            ->get(['opened_by', 'recorded_by', 'verified_by'])
            ->flatMap(fn (DailyRecap $recap): array => [$recap->opened_by, $recap->recorded_by, $recap->verified_by])
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->intersect($ids);

        // Gabungkan seluruh ID unik dari tabel operasional dan DailyRecap
        return $matchedIds
            ->merge($recapIds)
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Menentukan apakah user memiliki rekam transaksi, presensi, materai, mutasi, atau EOD.
     */
    public function hasOperationalHistory(): bool
    {
        return static::anyHasOperationalHistory([$this->id]);
    }

    /**
     * @param  Collection<int, int>|array<int, int>  $userIds
     * @return array<int, int>
     */
    private static function normalizeUserIds(Collection|array $userIds): array
    {
        return collect($userIds)
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, int>  $ids
     */
    private static function dailyRecapQueryForUsers(array $ids): Builder
    {
        return DailyRecap::where(function (Builder $query) use ($ids): void {
            $query->whereIn('opened_by', $ids)
                ->orWhereIn('recorded_by', $ids)
                ->orWhereIn('verified_by', $ids);
        });
    }
}
