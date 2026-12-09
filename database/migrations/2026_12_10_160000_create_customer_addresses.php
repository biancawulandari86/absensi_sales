<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Alamat tambahan customer (alamat utama tetap di tabel customers). Tanpa batas jumlah.
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->string('label', 100);
            $table->text('address')->nullable();
            $table->string('province_code', 13)->nullable();
            $table->string('province', 150)->nullable();
            $table->string('regency_code', 13)->nullable();
            $table->string('regency', 150)->nullable();
            $table->string('district_code', 13)->nullable();
            $table->string('district', 150)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index('customer_id');
        });

        // Alamat yang dikunjungi. NULL = alamat utama customer.
        Schema::table('visits', function (Blueprint $table) {
            $table->foreignId('customer_address_id')->nullable()->constrained('customer_addresses')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_address_id');
        });
        Schema::dropIfExists('customer_addresses');
    }
};
