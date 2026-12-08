<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payrolls', function (Blueprint $table) {
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payrolls', fn (Blueprint $table) => $table->dropColumn(['period_start', 'period_end']));
    }
};
