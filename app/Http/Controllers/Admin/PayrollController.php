<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Http\Request;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function __construct(
        protected PayrollService $payrollService
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'period' => 'nullable|date_format:Y-m',
            'q' => 'nullable|string|max:100',
            'role' => 'nullable|in:karyawan,atasan',
            'sort' => 'nullable|in:name,total_desc,total_asc',
        ]);

        $period = $request->get('period', Carbon::now()->format('Y-m'));
        $q = mb_strtolower(trim((string) $request->get('q', '')));

        $payrolls = Payroll::where('period', $period)
            ->with('user')
            ->when($q !== '', fn ($query) => $query->whereHas('user', fn ($u) => $u->where(function ($w) use ($q) {
                $w->whereRaw('LOWER(name) LIKE ?', ["%{$q}%"])->orWhereRaw('LOWER(employee_id) LIKE ?', ["%{$q}%"]);
            })))
            ->when($request->filled('role'), fn ($query) => $query->whereHas('user.role', fn ($r) => $r->where('name', $request->role)))
            ->when($request->sort === 'total_desc', fn ($query) => $query->orderByDesc('total_salary'))
            ->when($request->sort === 'total_asc', fn ($query) => $query->orderBy('total_salary'))
            ->when(! in_array($request->sort, ['total_desc', 'total_asc'], true), fn ($query) => $query->orderBy(User::select('name')->whereColumn('users.id', 'payrolls.user_id')))
            ->paginate(15)
            ->withQueryString();

        $summary = $this->payrollService->getPayrollSummary($period);

        return view('admin.payrolls.index', compact('payrolls', 'period', 'summary'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'period' => 'required|date_format:Y-m',
            'user_ids' => 'nullable|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $period = $request->period;
        $userIds = $request->user_ids;

        // Tanpa user dipilih: generate untuk semua sales (karyawan) + atasan
        if (empty($userIds)) {
            $users = User::whereHas('role', function($q) {
                $q->whereIn('name', ['karyawan', 'atasan']);
            })->get();
        } else {
            $users = User::whereIn('id', $userIds)->get();
        }

        $generated = 0;
        foreach ($users as $user) {
            $this->payrollService->calculatePayroll($user, $period);
            $generated++;
        }

        return redirect()
            ->route('admin.payrolls.index', ['period' => $period])
            ->with('success', "Payroll dibuat untuk {$generated} karyawan");
    }

    public function show(Payroll $payroll)
    {
        $payroll->load('user', 'generator');
        return view('admin.payrolls.show', compact('payroll'));
    }

    /** Koreksi per slip: bonus bulan ini + jumlah hari absen (mis. ada libur nasional). */
    public function update(Request $request, Payroll $payroll)
    {
        $data = $request->validate([
            'bonus' => 'required|numeric|min:0',
            'absent_days' => 'required|integer|min:0|max:31',
        ]);

        $old = $payroll->toArray();
        $payroll->fill($data);
        $payroll->leave_deduction = $payroll->absent_days * (float) $payroll->absent_rate;
        $payroll->total_salary = $payroll->computeTotal();
        $payroll->save();

        \App\Models\AuditLog::log('payroll_updated', 'Payroll', $payroll->id, $old, $payroll->toArray());

        return back()->with('success', 'Slip gaji diperbarui');
    }

    public function download(Request $request, Payroll $payroll)
    {
        return $this->payrollService->generateSlipPdf($payroll, $request->query('slip'));
    }
}
