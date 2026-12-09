<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Lupa check-out kerja: 'manual' = diisi sendiri (jam + alasan, tanpa foto/GPS), ditandai untuk admin.
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('close_type', 10)->nullable();
            $table->string('close_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['close_type', 'close_reason']);
        });
    }
};
