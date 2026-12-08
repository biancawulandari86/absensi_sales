<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\Request;

class CutiController extends Controller
{
    private function sales()
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'karyawan'))->orderBy('name');
    }

    /** Daftar pengajuan cuti semua sales. */
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
            'user_id' => 'nullable|integer',
            'leave_type_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $leaves = Leave::with('user', 'leaveType', 'approver')
            ->where('type', 'annual')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('leave_type_id'), fn ($q) => $q->where('leave_type_id', $request->leave_type_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('end_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->to))
            ->orderBy('start_date', 'desc')->paginate(15)->withQueryString();

        return view('admin.cuti.index', [
            'leaves' => $leaves,
            'employees' => $this->sales()->get(['id', 'name', 'employee_id']),
            'types' => LeaveType::orderBy('id')->get(),
        ]);
    }

    /** Saldo cuti semua sales + edit kuota per tahun. */
    public function balances(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $users = $this->sales()->get();

        return view('admin.cuti.balances', [
            'year' => $year,
            'users' => $users,
            'types' => LeaveType::active()->orderBy('id')->get(),
            'overrides' => LeaveBalance::where('year', $year)->get()->mapWithKeys(fn ($b) => [$b->user_id . '-' . $b->leave_type_id => $b->quota_days]),
            'summary' => $users->mapWithKeys(fn ($u) => [$u->id => LeaveBalanceService::summary($u, $year)->keyBy(fn ($r) => $r->type->id)]),
        ]);
    }

    /** Kuota per sales per tahun. Kosong = pakai default jenis cuti. */
    public function updateBalance(Request $request, User $user)
    {
        $data = $request->validate([
            'year' => 'required|integer|min:2020|max:2100',
            'quotas' => 'nullable|array',
            'quotas.*' => 'nullable|integer|min:0|max:365',
        ]);

        foreach (LeaveType::active()->get() as $type) {
            $value = $data['quotas'][$type->id] ?? null;
            $query = LeaveBalance::where('user_id', $user->id)->where('leave_type_id', $type->id)->where('year', $data['year']);
            if ($value === null || $value === '') {
                $query->delete();
            } else {
                LeaveBalance::updateOrCreate(
                    ['user_id' => $user->id, 'leave_type_id' => $type->id, 'year' => $data['year']],
                    ['quota_days' => (int) $value]
                );
            }
        }

        AuditLog::log('cuti_quota_updated', 'User', $user->id);

        return redirect()->route('admin.cuti.balances', ['year' => $data['year']])->with('success', 'Kuota cuti disimpan');
    }

    public function show(Leave $leave)
    {
        abort_unless($leave->isCuti(), 404);
        $leave->load('user', 'leaveType', 'approver');

        return view('admin.cuti.show', [
            'leave' => $leave,
            'balances' => LeaveBalanceService::summary($leave->user, $leave->start_date->year),
        ]);
    }

    public function approve(Request $request, Leave $leave)
    {
        abort_unless($leave->isCuti(), 404);
        if (! $leave->isPending()) {
            return back()->with('error', 'Pengajuan cuti ini sudah diproses');
        }
        $request->validate(['notes' => 'nullable|string|max:500']);

        $error = $leave->leaveType
            ? LeaveBalanceService::validate($leave->user, $leave->leaveType, $leave->start_date, $leave->end_date, (int) $leave->days, $leave->id, true)
            : 'Jenis cuti tidak ditemukan.';
        if ($error) {
            return back()->with('error', $error);
        }

        $old = $leave->toArray();
        $leave->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now(), 'notes' => $request->notes]);
        AuditLog::log('cuti_approved', 'Leave', $leave->id, $old, $leave->toArray());

        return redirect()->route('admin.cuti.index')->with('success', 'Cuti disetujui');
    }

    public function reject(Request $request, Leave $leave)
    {
        abort_unless($leave->isCuti(), 404);
        if (! $leave->isPending()) {
            return back()->with('error', 'Pengajuan cuti ini sudah diproses');
        }
        $request->validate(['notes' => 'required|string|max:500']);

        $old = $leave->toArray();
        $leave->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now(), 'notes' => $request->notes]);
        AuditLog::log('cuti_rejected', 'Leave', $leave->id, $old, $leave->toArray());

        return redirect()->route('admin.cuti.index')->with('success', 'Cuti ditolak');
    }
}
