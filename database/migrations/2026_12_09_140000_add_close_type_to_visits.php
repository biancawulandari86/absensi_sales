<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kunjungan lupa check-out: 'manual' = ditutup sales (jam + alasan), 'auto' = ditutup sistem saat check-out kerja.
        Schema::table('visits', function (Blueprint $table) {
            $table->string('close_type', 10)->nullable()->after('status');
            $table->text('close_reason')->nullable()->after('close_type');
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropColumn(['close_type', 'close_reason']);
        });
    }
};
