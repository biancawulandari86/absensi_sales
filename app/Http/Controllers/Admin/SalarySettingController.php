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
        'monthly_bonus' => 'Bonus / bulan',
        'leave_deduction_per_day' => 'Potongan absen / hari',
        'bpjs_kesehatan' => 'BPJS Kesehatan / bulan',
        'bpjs_ketenagakerjaan' => 'BPJS Ketenagakerjaan / bulan',
        'pph21' => 'PPh 21 / bulan',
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
            'startDay' => (int) Setting::get('payroll_start_day', 26),
            'endDay' => (int) Setting::get('payroll_end_day', 25),
            'range' => $start->translatedFormat('d M Y') . ' - ' . $end->translatedFormat('d M Y'),
        ]);
    }

    public function updatePeriod(Request $request)
    {
        $data = $request->validate([
            'payroll_start_day' => 'required|integer|min:1|max:28',
            'payroll_end_day' => 'required|integer|min:1|max:31',
        ]);
        $start = (int) $data['payroll_start_day'];
        $end = (int) $data['payroll_end_day'];

        // Cegah ada hari yang tidak masuk periode manapun
        if ($start > 1 && ! in_array($end, [$start - 1, $start], true)) {
            return back()->withErrors(['payroll_end_day' => 'Tanggal sampai harus ' . ($start - 1) . ' atau ' . $start . '.']);
        }

        $old = ['payroll_start_day' => Setting::get('payroll_start_day', 26), 'payroll_end_day' => Setting::get('payroll_end_day', 25)];
        Setting::set('payroll_start_day', $start, 'integer');
        Setting::set('payroll_end_day', $end, 'integer');

        AuditLog::log('payroll_period_updated', 'Setting', null, $old, $data);

        return back()->with('success', 'Periode payroll disimpan');
    }

    public function updateOperational(Request $request, User $user)
    {
        abort_unless($this->staff()->whereKey($user->id)->exists(), 404);

        $data = $request->validate([
            'items' => 'nullable|array|max:20',
            'items.*.name' => 'required|string|max:50',
            'items.*.type' => 'required|in:daily,monthly,fixed',
            'items.*.amount' => 'required|numeric|min:0',
        ]);
        $items = array_values(array_map(fn ($i) => [
            'name' => $i['name'], 'type' => $i['type'], 'amount' => (float) $i['amount'],
        ], $data['items'] ?? []));

        $old = $user->operationalItems();
        $user->update(['operational_items' => json_encode($items)]);

        AuditLog::log('operational_updated', 'User', $user->id, ['items' => $old], ['items' => $items]);

        return back()->with('success', 'Biaya operasional ' . $user->name . ' disimpan');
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
