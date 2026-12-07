<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Leave;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
            'type' => 'nullable|in:sick,annual,unpaid,other',
            'user_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $user = auth()->user();
        $employees = \App\Models\User::where('supervisor_id', $user->id)->orderBy('name')->get(['id', 'name', 'employee_id']);
        $subordinateIds = $employees->pluck('id');

        $leaves = Leave::whereIn('user_id', $subordinateIds)
            ->with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id)) // tetap dibatasi bawahan
            ->when($request->filled('from'), fn ($q) => $q->whereDate('end_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('start_date', '<=', $request->to))
            ->orderBy('start_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('atasan.leaves.index', compact('leaves', 'employees'));
    }

    public function show(Leave $leave)
    {
        // Ensure leave belongs to subordinate
        if ($leave->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

        return view('atasan.leaves.show', compact('leave'));
    }

    public function approve(Request $request, Leave $leave)
    {
        // Ensure leave belongs to subordinate
        if ($leave->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

        if ($leave->status !== 'pending') {
            return back()->with('error', 'This leave request has already been processed');
        }

        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $oldValues = $leave->toArray();

        $leave->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $request->notes,
        ]);

        // Log audit
        \App\Models\AuditLog::log('leave_approved', 'Leave', $leave->id, $oldValues, $leave->toArray());

        return redirect()
            ->route('atasan.leaves.index')
            ->with('success', 'Leave request approved successfully');
    }

    public function reject(Request $request, Leave $leave)
    {
        // Ensure leave belongs to subordinate
        if ($leave->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

        if ($leave->status !== 'pending') {
            return back()->with('error', 'This leave request has already been processed');
        }

        $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        $oldValues = $leave->toArray();

        $leave->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $request->notes,
        ]);

        // Log audit
        \App\Models\AuditLog::log('leave_rejected', 'Leave', $leave->id, $oldValues, $leave->toArray());

        return redirect()
            ->route('atasan.leaves.index')
            ->with('success', 'Leave request rejected');
    }
}
