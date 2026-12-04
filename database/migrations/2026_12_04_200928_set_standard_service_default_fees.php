<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Samakan tarif default layanan standar dengan aturan loket.
     */
    public function up(): void
    {
        $standardServiceCodes = [
            'setor_tunai_bni',
            'pulsa_indosat',
            'pulsa_tsel',
            'pulsa_xl',
            'pulsa_3',
            'pln_prepaid',
            'pln',
            'bpjs',
            'topup_gopay',
            'topup_spay',
            'topup_dana',
            'telkom',
            'pdam',
            'tarik_tunai',
            'tagihan_telepon',
            'bayar_spp',
        ];

        DB::table('transaction_types')
            ->whereIn('code', $standardServiceCodes)
            ->update([
                'default_admin_fee' => 3000,
                'default_agent_fee' => 1500,
            ]);

        DB::table('transaction_types')
            ->where('code', 'setor_tunai_antar_bank')
            ->update([
                'default_admin_fee' => 9000,
                'default_agent_fee' => 4500,
            ]);

        DB::table('transaction_types')
            ->where('code', 'materai')
            ->update([
                'default_admin_fee' => 0,
                'default_agent_fee' => 0,
            ]);

        $now = now();

        DB::table('transaction_types')->insertOrIgnore([
            'code' => 'bayar_spp',
            'name' => 'Bayar SPP',
            'default_admin_fee' => 3000,
            'default_agent_fee' => 1500,
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Nilai tarif sebelumnya bercampur dan tidak bisa dipulihkan dengan aman.
     */
    public function down(): void
    {
        //
    }
};
