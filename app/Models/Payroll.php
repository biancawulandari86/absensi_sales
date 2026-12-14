<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payroll extends Model
{
    protected $fillable = [
        'user_id',
        'period',
        'period_start',
        'period_end',
        'base_salary',
        'attendance_days',
        'total_work_days',
        'late_penalty',
        'early_leave_penalty',
        'overtime_bonus',
        'leave_deduction',
        'operational_allowance',
        'operational_items', 'bonus', 'absent_days', 'absent_rate', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'pph21',
        'total_salary',
        'generated_at',
        'generated_by',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'period_start' => 'date',
        'period_end' => 'date',
        'operational_items' => 'array',
    ];

    public function getRangeLabel(): string
    {
        return $this->period_start && $this->period_end
            ? $this->period_start->translatedFormat('d M Y') . ' - ' . $this->period_end->translatedFormat('d M Y')
            : $this->getFormattedPeriod();
    }

    /** Teks hitungan satu item operasional, untuk slip. */
    public function operationalFormula(array $item): string
    {
        $amount = 'Rp ' . number_format($item['amount'], 0, ',', '.');

        return match ($item['type']) {
            'daily' => $amount . ' x ' . $this->attendance_days . ' hari hadir',
            'monthly' => $amount . ' x ' . min($this->attendance_days, $this->total_work_days) . '/' . $this->total_work_days . ' hari',
            default => 'Tetap',
        };
    }

    /** Slip dipecah 3: gaji bulanan, biaya operasional, bonus (jumlah ketiganya = total_salary). */
    public const SLIPS = [
        'gaji' => 'Slip Gaji Bulanan',
        'operasional' => 'Slip Biaya Operasional',
        'bonus' => 'Slip Bonus',
    ];

    /** Total per slip. gaji = gaji pokok - potongan absen - BPJS - PPh 21. */
    public function slipTotal(string $type): float
    {
        return match ($type) {
            'gaji' => (float) $this->base_salary - (float) $this->leave_deduction
                - (float) $this->bpjs_kesehatan - (float) $this->bpjs_ketenagakerjaan - (float) $this->pph21,
            'operasional' => (float) $this->operational_allowance,
            'bonus' => (float) $this->bonus,
            default => 0.0,
        };
    }

    /** Total kotor = gaji pokok + biaya operasional + bonus (sebelum potongan). */
    public function getGrossAttribute(): float
    {
        return (float) $this->base_salary + (float) $this->operational_allowance + (float) $this->bonus;
    }

    /** Total potongan = potongan absen + BPJS Kesehatan + BPJS Ketenagakerjaan + PPh 21. */
    public function getTotalDeductionAttribute(): float
    {
        return (float) $this->leave_deduction + (float) $this->bpjs_kesehatan + (float) $this->bpjs_ketenagakerjaan + (float) $this->pph21;
    }

    /** Total dihitung dari komponen yang tersimpan. */
    public function computeTotal(): float
    {
        return (float) $this->base_salary + (float) $this->operational_allowance + (float) $this->bonus
            - (float) $this->leave_deduction - (float) $this->bpjs_kesehatan - (float) $this->bpjs_ketenagakerjaan - (float) $this->pph21;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function generator()
    {
        return $this->belongsTo(User::class, 'generated_by');
    }

    public function getFormattedPeriod(): string
    {
        $date = \Carbon\Carbon::createFromFormat('Y-m-d', $this->period . '-01');
        return $date->translatedFormat('F Y');
    }

    public function getFormattedBaseSalary(): string
    {
        return 'Rp ' . number_format($this->base_salary, 0, ',', '.');
    }

    public function getFormattedTotalSalary(): string
    {
        return 'Rp ' . number_format($this->total_salary, 0, ',', '.');
    }
}
