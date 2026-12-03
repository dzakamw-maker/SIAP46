<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::transaction(function (): void {
            $guruRole = DB::table('roles')->where('name', 'Guru')->first();
            if (! $guruRole) {
                return;
            }

            if (DB::table('users')->where('role_id', $guruRole->id)->exists()) {
                $adminRoleId = DB::table('roles')->where('name', 'Admin')->value('id');

                if (! $adminRoleId) {
                    $now = now();
                    $adminRoleId = DB::table('roles')->insertGetId([
                        'name' => 'Admin',
                        'description' => 'Administrator / Guru',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                DB::table('users')
                    ->where('role_id', $guruRole->id)
                    ->update(['role_id' => $adminRoleId]);
            }

            DB::table('roles')->where('id', $guruRole->id)->delete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Role Guru sengaja dihapus permanen agar sistem hanya memiliki Admin dan Kasir.
    }
};
