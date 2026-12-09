<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('province_code', 13)->nullable();
            $table->string('province', 150)->nullable();
            $table->string('regency_code', 13)->nullable();
            $table->string('regency', 150)->nullable();
            $table->string('district_code', 13)->nullable();
            $table->string('district', 150)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['province_code', 'province', 'regency_code', 'regency', 'district_code', 'district']);
        });
    }
};
