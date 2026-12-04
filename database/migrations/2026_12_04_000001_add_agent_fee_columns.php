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
            $table->decimal('default_agent_fee', 15, 2)->default(0)->after('default_admin_fee');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('agent_fee', 15, 2)->default(0)->after('admin_fee');
        });

        DB::table('transaction_types')->update([
            'default_agent_fee' => DB::raw('default_admin_fee'),
        ]);

        DB::table('transactions')->update([
            'agent_fee' => DB::raw('admin_fee'),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('agent_fee');
        });

        Schema::table('transaction_types', function (Blueprint $table) {
            $table->dropColumn('default_agent_fee');
        });
    }
};
