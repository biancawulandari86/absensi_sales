<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Leave;
use App\Models\User;
use App\Services\LeaveBalanceService;
use Illuminate\Http\Request;

class CutiController extends Controller
{
    private function mine(Leave $leave): void
    {
        abort_unless($leave->isCuti() && $leave->user->supervisor_id === auth()->id(), 403);
    }

    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
            'user_id' => 'nullable|integer',
            'year' => 'nullable|integer|min:2020|max:2100',
        ]);
        $year = (int) $request->input('year', now()->year);

        $employees = User::where('supervisor_id', auth()->id())->orderBy('name')->get();

        $leaves = Leave::with('user', 'leaveType')
            ->where('type', 'annual')
            ->whereIn('user_id', $employees->pluck('id'))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->orderBy('start_date', 'desc')->paginate(15)->withQueryString();

        $balances = $employees->mapWithKeys(fn ($u) => [$u->id => LeaveBalanceService::summary($u, $year)]);

        return view('atasan.cuti.index', compact('leaves', 'employees', 'balances', 'year'));
    }

    public function show(Leave $leave)
    {
        $this->mine($leave);
        $leave->load('leaveType', 'approver', 'user');

        return view('atasan.cuti.show', [
            'leave' => $leave,
            'balances' => LeaveBalanceService::summary($leave->user, $leave->start_date->year),
        ]);
    }

    public function approve(Request $request, Leave $leave)
    {
        $this->mine($leave);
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

        return redirect()->route('atasan.cuti.index')->with('success', 'Cuti disetujui');
    }

    public function reject(Request $request, Leave $leave)
    {
        $this->mine($leave);
        if (! $leave->isPending()) {
            return back()->with('error', 'Pengajuan cuti ini sudah diproses');
        }
        $request->validate(['notes' => 'required|string|max:500']);

        $old = $leave->toArray();
        $leave->update(['status' => 'rejected', 'approved_by' => auth()->id(), 'approved_at' => now(), 'notes' => $request->notes]);
        AuditLog::log('cuti_rejected', 'Leave', $leave->id, $old, $leave->toArray());

        return redirect()->route('atasan.cuti.index')->with('success', 'Cuti ditolak');
    }
}
