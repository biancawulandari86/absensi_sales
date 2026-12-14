<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'payrolls'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->decimal('pph21', 15, 2)->default(0));
        }
    }

    public function down(): void
    {
        foreach (['users', 'payrolls'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('pph21'));
        }
    }
};
