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
            $table->foreignId('opening_verified_by')
                ->nullable()
                ->after('opened_by')
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('opening_verified_at')
                ->nullable()
                ->after('opening_verified_by');
            $table->string('opening_verification_note', 255)
                ->nullable()
                ->after('opening_verified_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('daily_recaps', function (Blueprint $table) {
            $table->dropConstrainedForeignId('opening_verified_by');
            $table->dropColumn(['opening_verified_at', 'opening_verification_note']);
        });
    }
};
