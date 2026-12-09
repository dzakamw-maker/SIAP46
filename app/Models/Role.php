<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model peran pengguna (misalnya Admin dan Kasir) untuk pengaturan hak akses.
 */
class Role extends Model
{
    use HasFactory;

    // Kolom yang boleh diisi massal saat membuat atau memperbarui role
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * Daftar pengguna yang memiliki peran ini.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
