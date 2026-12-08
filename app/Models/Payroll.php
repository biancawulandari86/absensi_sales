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
        'operational_allowance', 'bonus', 'absent_days', 'absent_rate', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan',
        'total_salary',
        'generated_at',
        'generated_by',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'period_start' => 'date',
        'period_end' => 'date',
    ];

    public function getRangeLabel(): string
    {
        return $this->period_start && $this->period_end
            ? $this->period_start->format('d M Y') . ' - ' . $this->period_end->format('d M Y')
            : $this->getFormattedPeriod();
    }

    /** Total dihitung dari komponen yang tersimpan. */
    public function computeTotal(): float
    {
        return (float) $this->base_salary + (float) $this->operational_allowance + (float) $this->bonus
            - (float) $this->leave_deduction - (float) $this->bpjs_kesehatan - (float) $this->bpjs_ketenagakerjaan;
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
        return $date->format('F Y');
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
