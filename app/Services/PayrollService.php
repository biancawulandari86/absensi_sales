<?php

namespace App\Services;

use App\Models\Payroll;
use App\Models\User;
use App\Models\Attendance;
use App\Models\Setting;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;

class PayrollService
{
    /**
     * Rentang tanggal periode. Periode 'Y-m' = bulan tempat periode BERAKHIR.
     * Default 26 bulan lalu s.d. 25 bulan ini. Mulai 1 = bulan kalender.
     */
    public static function periodRange(string $period): array
    {
        $startDay = min(28, max(1, (int) Setting::get('payroll_start_day', 26)));
        $month = Carbon::createFromFormat('Y-m-d', $period . '-01')->startOfDay();

        if ($startDay === 1) {
            return [$month, $month->copy()->endOfMonth()];
        }

        $endDay = (int) Setting::get('payroll_end_day', 25);

        return [
            $month->copy()->subMonth()->day($startDay),
            $month->copy()->day(min($endDay, $month->daysInMonth))->endOfDay(),
        ];
    }

    /**
     * Calculate payroll for a user in a specific period
     */
    public function calculatePayroll(User $user, string $period): Payroll
    {
        [$startDate, $endDate] = self::periodRange($period);

        // Get base salary
        $baseSalary = $user->base_salary;

        // Calculate total work days in month (excluding weekends)
        $totalWorkDays = $this->calculateWorkDays($startDate, $endDate);

        // Tanggal yang ada check-in valid
        $presentDates = Attendance::where('user_id', $user->id)
            ->whereBetween('date', [$startDate, $endDate])
            ->where('status', 'valid')
            ->whereNotNull('check_in')
            ->get(['date'])
            ->map(fn ($a) => $a->date->toDateString())
            ->unique();

        // Absen = hari Senin-Jumat tanpa check-in. Cuti + sakit bersurat (approved) tidak dihitung.
        // Hari ini belum dihitung.
        $leaveDays = \App\Models\Leave::approvedMap([$user->id], $startDate, $endDate)[$user->id] ?? [];
        $paidDates = array_keys(array_filter($leaveDays, fn ($l) => $l->isPaid()));
        $absentDays = 0;
        $last = $endDate->copy()->min(Carbon::yesterday()->endOfDay())->copy();
        for ($day = $startDate->copy(); $day->lte($last); $day->addDay()) {
            if ($day->isWeekday() && ! $presentDates->contains($day->toDateString())
                && ! in_array($day->toDateString(), $paidDates, true)) {
                $absentDays++;
            }
        }

        $absentRate = (float) $user->leave_deduction_per_day;

        // Operasional: harian x hari hadir; bulanan proporsional (maks 100%); tetap utuh
        $present = $presentDates->count();
        $ratio = $totalWorkDays > 0 ? min(1, $present / $totalWorkDays) : 0;
        $operational = array_map(fn ($item) => $item + ['total' => round(match ($item['type']) {
            'daily' => $item['amount'] * $present,
            'monthly' => $item['amount'] * $ratio,
            default => $item['amount'],
        })], $user->operationalItems());

        $payroll = Payroll::firstOrNew(['user_id' => $user->id, 'period' => $period]);
        $payroll->fill([
            'period_start' => $startDate->toDateString(),
            'period_end' => $endDate->toDateString(),
            'base_salary' => $baseSalary,
            'attendance_days' => $presentDates->count(),
            'total_work_days' => $totalWorkDays,
            'late_penalty' => 0,
            'early_leave_penalty' => 0,
            'overtime_bonus' => 0,
            'operational_allowance' => array_sum(array_column($operational, 'total')),
            'operational_items' => $operational,
            'bonus' => (float) $user->monthly_bonus,
            'absent_days' => $absentDays,
            'absent_rate' => $absentRate,
            'leave_deduction' => $absentDays * $absentRate,
            'bpjs_kesehatan' => (float) $user->bpjs_kesehatan,
            'bpjs_ketenagakerjaan' => (float) $user->bpjs_ketenagakerjaan,
            'pph21' => (float) $user->pph21,
            'generated_at' => now(),
            'generated_by' => auth()->id(),
        ]);
        $payroll->total_salary = $payroll->computeTotal();
        $payroll->save();

        // Log audit
        \App\Models\AuditLog::log('payroll_generated', 'Payroll', $payroll->id, null, $payroll->toArray());

        return $payroll;
    }

    /**
     * Calculate work days (excluding weekends)
     */
    protected function calculateWorkDays(Carbon $start, Carbon $end): int
    {
        $workDays = 0;
        $current = $start->copy();

        while ($current->lte($end)) {
            if ($current->isWeekday()) {
                $workDays++;
            }
            $current->addDay();
        }

        return $workDays;
    }

    /**
     * Generate salary slip PDF
     */
    public function generateSlipPdf(Payroll $payroll, ?string $slip = null, bool $preview = false): \Illuminate\Http\Response
    {
        // $slip: gaji | operasional | bonus; null = ketiganya (satu halaman per slip)
        $slips = isset(Payroll::SLIPS[$slip]) ? [$slip] : array_keys(Payroll::SLIPS);

        $data = [
            'slips' => $slips,
            'payroll' => $payroll,
            'user' => $payroll->user,
            'company_name' => Setting::get('company_name', 'PT. Absensi Modern Indonesia'),
            'company_address' => Setting::get('company_address', 'Jakarta, Indonesia'),
        ];

        // Preview popup: HTML dari template PDF yang sama (iframe PDF tidak tampil di banyak HP)
        if ($preview) {
            $html = view('pdf.salary-slip', $data)->render();

            return response(str_replace('</head>', '<meta name="viewport" content="width=device-width, initial-scale=1"><style>body{padding:16px;background:#fff}</style></head>', $html));
        }

        $pdf = Pdf::loadView('pdf.salary-slip', $data);
        
        return $pdf->download('slip-' . (count($slips) === 1 ? $slips[0] : 'gaji-lengkap') . '-' . $payroll->user->employee_id . '-' . $payroll->period . '.pdf');
    }

    /**
     * Rekap angka kartu halaman payroll admin dari kumpulan payroll (satu periode, sudah terfilter).
     * $visitCounts = [user_id => jumlah kunjungan di periode].
     */
    public function recap($payrolls, array $visitCounts = []): array
    {
        $sum = fn (string $col) => (float) $payrolls->sum($col);
        $n = $payrolls->count();

        $gaji = $sum('base_salary');
        $ops = $sum('operational_allowance');
        $bonus = $sum('bonus');
        $absen = $sum('leave_deduction');
        $kes = $sum('bpjs_kesehatan');
        $tk = $sum('bpjs_ketenagakerjaan');
        $pph = $sum('pph21');

        return [
            'sales' => $n,
            'operasional' => $ops,
            'gaji' => $gaji,
            'bonus' => $bonus,
            'bruto' => $gaji + $ops + $bonus,
            'avg_hadir' => $n > 0 ? round((float) $payrolls->avg('attendance_days'), 1) : 0,
            'kunjungan' => (int) $payrolls->sum(fn ($p) => $visitCounts[$p->user_id] ?? 0),
            'absen' => $absen,
            'bpjs_kes' => $kes,
            'bpjs_tk' => $tk,
            'pph21' => $pph,
            'potongan' => $absen + $kes + $tk + $pph,
            'bersih' => $sum('total_salary'),
        ];
    }

    /**
     * Get payroll summary for a period
     */
    public function getPayrollSummary(string $period): array
    {
        $payrolls = Payroll::where('period', $period)->with('user')->get();

        return [
            'total_employees' => $payrolls->count(),
            'total_base_salary' => $payrolls->sum('base_salary'),
            'total_penalties' => $payrolls->sum('late_penalty') + $payrolls->sum('early_leave_penalty') + $payrolls->sum('leave_deduction') + $payrolls->sum('bpjs_kesehatan') + $payrolls->sum('bpjs_ketenagakerjaan') + $payrolls->sum('pph21'),
            'total_bonuses' => $payrolls->sum('bonus') + $payrolls->sum('operational_allowance'),
            'total_payroll' => $payrolls->sum('total_salary'),
            'average_salary' => $payrolls->count() > 0 ? $payrolls->sum('total_salary') / $payrolls->count() : 0,
        ];
    }
}
