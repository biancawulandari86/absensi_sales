<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fitur lembur dihapus (jam kerja sales fleksibel). Kolom tarif lembur per user dibuang.
     * Tabel `overtimes` SENGAJA dibiarkan (data lama aman); drop manual bila sudah tidak perlu.
     */
    public function up(): void
    {
        if (Schema::hasColumn('users', 'overtime_rate_per_hour')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('overtime_rate_per_hour');
            });
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('overtime_rate_per_hour', 15, 2)->default(0)->after('base_salary');
        });
    }
};
