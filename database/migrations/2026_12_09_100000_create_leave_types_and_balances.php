<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Jenis cuti (diatur admin di Settings -> Jenis Cuti). quota_days NULL = tanpa batas.
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->unsignedSmallInteger('quota_days')->nullable();
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Kuota per sales per jenis per tahun. Tanpa baris = pakai quota_days jenis cuti.
        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('leave_type_id')->constrained()->onDelete('cascade');
            $table->unsignedSmallInteger('year');
            $table->unsignedSmallInteger('quota_days');
            $table->timestamps();
            $table->unique(['user_id', 'leave_type_id', 'year']);
        });

        // Cuti = baris leaves dengan type 'annual' + leave_type_id.
        Schema::table('leaves', function (Blueprint $table) {
            $table->foreignId('leave_type_id')->nullable()->constrained('leave_types')->onDelete('restrict');
        });

        $now = now();
        $tahunan = DB::table('leave_types')->insertGetId([
            'name' => 'Cuti Tahunan', 'quota_days' => 12, 'requires_attachment' => false,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('leave_types')->insert([
            'name' => 'Cuti Khusus', 'quota_days' => null, 'requires_attachment' => true,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        // Data cuti lama (type annual) ikut jadi Cuti Tahunan
        DB::table('leaves')->where('type', 'annual')->update(['leave_type_id' => $tahunan]);
    }

    public function down(): void
    {
        Schema::table('leaves', function (Blueprint $table) {
            $table->dropConstrainedForeignId('leave_type_id');
        });
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
