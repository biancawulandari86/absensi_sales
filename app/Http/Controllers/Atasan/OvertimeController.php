<?php

namespace App\Http\Controllers\Atasan;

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

        $user = auth()->user();
        $employees = \App\Models\User::where('supervisor_id', $user->id)->orderBy('name')->get(['id', 'name', 'employee_id']);
        $subordinateIds = $employees->pluck('id');

        $overtimes = Overtime::whereIn('user_id', $subordinateIds)
            ->with('user')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id)) // tetap dibatasi bawahan
            ->when($request->filled('from'), fn ($q) => $q->whereDate('date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('date', '<=', $request->to))
            ->orderBy('date', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('atasan.overtimes.index', compact('overtimes', 'employees'));
    }

    public function show(Overtime $overtime)
    {
        // Ensure overtime belongs to subordinate
        if ($overtime->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

        return view('atasan.overtimes.show', compact('overtime'));
    }

    public function approve(Request $request, Overtime $overtime)
    {
        // Ensure overtime belongs to subordinate
        if ($overtime->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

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

        // Log audit
        \App\Models\AuditLog::log('overtime_approved', 'Overtime', $overtime->id, $oldValues, $overtime->toArray());

        return redirect()
            ->route('atasan.overtimes.index')
            ->with('success', 'Overtime request approved successfully');
    }

    public function reject(Request $request, Overtime $overtime)
    {
        // Ensure overtime belongs to subordinate
        if ($overtime->user->supervisor_id !== auth()->id()) {
            abort(403);
        }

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

        // Log audit
        \App\Models\AuditLog::log('overtime_rejected', 'Overtime', $overtime->id, $oldValues, $overtime->toArray());

        return redirect()
            ->route('atasan.overtimes.index')
            ->with('success', 'Overtime request rejected');
    }
}
