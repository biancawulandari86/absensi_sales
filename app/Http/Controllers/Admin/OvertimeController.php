<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Overtime;
use Illuminate\Http\Request;

class OvertimeController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:pending,approved,rejected',
            'user_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $overtimes = Overtime::with('user', 'approver')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->to))
            ->orderBy('date', 'desc')
            ->paginate(15)
            ->withQueryString();

        $employees = \App\Models\User::orderBy('name')->get(['id', 'name', 'employee_id']);

        return view('admin.overtimes.index', compact('overtimes', 'employees'));
    }

    public function show(Overtime $overtime)
    {
        $overtime->load('user', 'approver');
        return view('admin.overtimes.show', compact('overtime'));
    }

    public function approve(Request $request, Overtime $overtime)
    {
        if ($overtime->status !== 'pending') {
            return back()->with('error', 'This overtime request has already been processed');
        }

        $request->validate([
            'notes' => 'nullable|string|max:500',
        ]);

        $oldValues = $overtime->toArray();

        $overtime->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $request->notes,
        ]);

        \App\Models\AuditLog::log('overtime_approved', 'Overtime', $overtime->id, $oldValues, $overtime->toArray());

        return redirect()
            ->route('admin.overtimes.index')
            ->with('success', 'Overtime request approved successfully');
    }

    public function reject(Request $request, Overtime $overtime)
    {
        if ($overtime->status !== 'pending') {
            return back()->with('error', 'This overtime request has already been processed');
        }

        $request->validate([
            'notes' => 'required|string|max:500',
        ]);

        $oldValues = $overtime->toArray();

        $overtime->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'notes' => $request->notes,
        ]);

        \App\Models\AuditLog::log('overtime_rejected', 'Overtime', $overtime->id, $oldValues, $overtime->toArray());

        return redirect()
            ->route('admin.overtimes.index')
            ->with('success', 'Overtime request rejected');
    }
}
