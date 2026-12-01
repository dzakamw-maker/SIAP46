<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('transaction_types', function (Blueprint $table) {
            $table->decimal('default_admin_fee', 15, 2)->default(0)->after('description');
        });

        $defaultFees = [
            'setor_tunai_bni' => 2500,
            'setor_tunai_antar_bank' => 6500,
            'tarik_tunai' => 3000,
            'topup_gopay' => 2000,
            'topup_spay' => 2000,
            'topup_dana' => 2000,
            'pulsa_indosat' => 1500,
            'pulsa_tsel' => 1500,
            'pulsa_xl' => 1500,
            'pulsa_3' => 1500,
            'pln_prepaid' => 3000,
            'pln' => 2500,
            'bpjs' => 2500,
            'telkom' => 2500,
            'pdam' => 2500,
            'tagihan_telepon' => 2500,
            'bayar_spp' => 2500,
            'materai' => 0,
        ];

        foreach ($defaultFees as $code => $fee) {
            DB::table('transaction_types')
                ->where('code', $code)
                ->update(['default_admin_fee' => $fee]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_types', function (Blueprint $table) {
            $table->dropColumn('default_admin_fee');
        });
    }
};
