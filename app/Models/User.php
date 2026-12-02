<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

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
     * Mengecek apakah salah satu user dalam daftar memiliki histori operasional di sistem.
     *
     * @param  Collection<int, int>|array<int, int>  $userIds
     */
    public static function anyHasOperationalHistory(Collection|array $userIds): bool
    {
        $ids = collect($userIds)->filter()->values()->all();
        if ($ids === []) {
            return false;
        }

        return Transaction::whereIn('cashier_id', $ids)->exists()
            || StaffAttendance::whereIn('user_id', $ids)->exists()
            || StampDutyRecord::whereIn('cashier_id', $ids)->exists()
            || BalanceMutation::whereIn('user_id', $ids)->exists()
            || DailyRecap::where(function ($query) use ($ids): void {
                $query->whereIn('opened_by', $ids)
                    ->orWhereIn('recorded_by', $ids)
                    ->orWhereIn('verified_by', $ids);
            })->exists();
    }

    /**
     * Menentukan apakah user memiliki rekam transaksi, presensi, materai, mutasi, atau EOD.
     */
    public function hasOperationalHistory(): bool
    {
        return static::anyHasOperationalHistory([$this->id]);
    }
}
