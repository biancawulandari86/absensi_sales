<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jam kerja dihapus (sales fleksibel). Setelan payroll pindah dari
     * global (settings) ke per-user (sales dan atasan beda-beda).
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('overtime_rate_per_hour', 15, 2)->default(0)->after('base_salary');
            $table->decimal('leave_deduction_per_day', 15, 2)->default(0)->after('overtime_rate_per_hour');
        });

        // Salin nilai global lama ke semua user supaya hitungan payroll tidak mendadak jadi 0
        foreach (['overtime_rate_per_hour', 'leave_deduction_per_day'] as $key) {
            $value = DB::table('settings')->where('key', $key)->value('value');
            if ($value !== null) {
                DB::table('users')->update([$key => (float) $value]);
            }
        }

        DB::table('settings')->whereIn('key', [
            'work_start_time',
            'work_end_time',
            'late_tolerance',
            'late_penalty_per_minute',
            'overtime_rate_per_hour',
            'leave_deduction_per_day',
        ])->delete();
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['overtime_rate_per_hour', 'leave_deduction_per_day']);
        });
    }
};
