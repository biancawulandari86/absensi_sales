<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pivot ke absensi SALES:
 * - lokasi kantor dihapus (tidak ada validasi radius kantor)
 * - attendances: simpan akurasi GPS + hash foto
 * - customers: data customer milik sales
 * - visits: kunjungan sales ke customer (check-in/out + foto bertimestamp + GPS)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('office_locations');

        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('check_in_accuracy', 8, 2)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->string('check_in_photo_hash', 64)->nullable();
            $table->string('check_out_photo_hash', 64)->nullable();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // sales pemilik
            $table->string('name');
            $table->string('company')->nullable();
            $table->string('pic_name')->nullable();
            $table->string('phone', 50)->nullable();
            $table->text('address')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('user_id');
            $table->index('name');
        });

        Schema::create('visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('attendance_id')->nullable()->constrained()->nullOnDelete();
            $table->date('visit_date');
            $table->string('purpose', 30)->default('visit');
            $table->string('status', 20)->default('ongoing'); // ongoing | done

            // Check-in kunjungan
            $table->timestamp('check_in_at');
            $table->decimal('check_in_latitude', 10, 8);
            $table->decimal('check_in_longitude', 11, 8);
            $table->decimal('check_in_accuracy', 8, 2)->nullable();
            $table->text('check_in_address')->nullable();
            $table->string('check_in_photo')->nullable();
            $table->string('check_in_photo_hash', 64)->nullable();
            $table->integer('check_in_distance')->nullable(); // meter dari titik customer

            // Check-out kunjungan
            $table->timestamp('check_out_at')->nullable();
            $table->decimal('check_out_latitude', 10, 8)->nullable();
            $table->decimal('check_out_longitude', 11, 8)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();
            $table->text('check_out_address')->nullable();
            $table->string('check_out_photo')->nullable();
            $table->string('check_out_photo_hash', 64)->nullable();
            $table->integer('check_out_distance')->nullable();

            $table->integer('duration_minutes')->nullable();
            $table->boolean('is_off_location')->default(false); // di luar radius customer
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'visit_date']);
            $table->index('customer_id');
            $table->index('visit_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
        Schema::dropIfExists('customers');

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['check_in_accuracy', 'check_out_accuracy', 'check_in_photo_hash', 'check_out_photo_hash']);
        });

        Schema::create('office_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->integer('radius')->default(100);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }
};
