<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kendaraan fasilitas kantor, dipasang ke satu sales/atasan.
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('plate', 20)->unique();
            $table->string('name', 100);
            $table->string('fuel_type', 20)->default('pertalite');
            $table->decimal('km_per_liter', 5, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // Klaim pembelian BBM: foto nota + angka odometer, di-ACC admin. Hanya audit, tidak masuk payroll.
        Schema::create('fuel_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->restrictOnDelete();
            $table->date('claim_date');
            $table->string('fuel_type', 20);
            $table->decimal('liters', 8, 2);
            $table->decimal('price_per_liter', 10, 2)->nullable();
            $table->decimal('total_amount', 12, 2);
            $table->unsignedInteger('odometer_km');
            $table->boolean('full_tank')->default(true);
            $table->string('receipt_photo');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();

            $table->index(['vehicle_id', 'claim_date']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_claims');
        Schema::dropIfExists('vehicles');
    }
};
