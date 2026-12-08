<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $cols = [
        'users' => ['operational_daily_rate', 'monthly_bonus', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan'],
        'payrolls' => ['operational_allowance', 'bonus', 'absent_days', 'absent_rate', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan'],
    ];

    public function up(): void
    {
        foreach ($this->cols as $name => $cols) {
            Schema::table($name, function (Blueprint $table) use ($cols) {
                foreach ($cols as $col) {
                    $col === 'absent_days'
                        ? $table->integer($col)->default(0)
                        : $table->decimal($col, 15, 2)->default(0);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->cols as $name => $cols) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn($cols));
        }
    }
};
