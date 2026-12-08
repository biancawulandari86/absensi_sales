<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Http\Request;

class SalarySettingController extends Controller
{
    /** Komponen gaji per user. Kunci = kolom di tabel users. */
    public const FIELDS = [
        'base_salary' => 'Gaji pokok / bulan',
        'operational_daily_rate' => 'Operasional / hari',
        'monthly_bonus' => 'Bonus / bulan',
        'leave_deduction_per_day' => 'Potongan absen / hari',
        'bpjs_kesehatan' => 'BPJS Kesehatan / bulan',
        'bpjs_ketenagakerjaan' => 'BPJS Ketenagakerjaan / bulan',
    ];

    private function staff()
    {
        return User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name');
    }

    public function index()
    {
        [$start, $end] = PayrollService::periodRange(now()->format('Y-m'));

        return view('admin.salaries.index', [
            'users' => $this->staff()->get(),
            'fields' => self::FIELDS,
            'startDay' => (int) Setting::get('payroll_start_day', 1),
            'range' => $start->format('d M Y') . ' - ' . $end->format('d M Y'),
        ]);
    }

    public function updatePeriod(Request $request)
    {
        $data = $request->validate(['payroll_start_day' => 'required|integer|min:1|max:28']);
        $old = ['payroll_start_day' => Setting::get('payroll_start_day', 1)];
        Setting::set('payroll_start_day', $data['payroll_start_day'], 'integer');

        AuditLog::log('payroll_period_updated', 'Setting', null, $old, $data);

        return back()->with('success', 'Periode payroll disimpan');
    }

    public function update(Request $request, User $user)
    {
        abort_unless($this->staff()->whereKey($user->id)->exists(), 404);

        $data = $request->validate(array_map(fn () => 'required|numeric|min:0', self::FIELDS));
        $old = $user->only(array_keys(self::FIELDS));
        $user->update($data);

        AuditLog::log('salary_setting_updated', 'User', $user->id, $old, $data);

        return back()->with('success', 'Pengaturan gaji ' . $user->name . ' disimpan');
    }
}
