<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('daily_recaps', function (Blueprint $table) {
            $table->decimal('system_bni_balance', 15, 2)->nullable()->after('stamp_remaining_value');
            $table->decimal('system_cash_amount', 15, 2)->nullable()->after('system_bni_balance');
            $table->integer('system_stamp_count')->nullable()->after('system_cash_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_recaps', function (Blueprint $table) {
            $table->dropColumn(['system_bni_balance', 'system_cash_amount', 'system_stamp_count']);
        });
    }
};
