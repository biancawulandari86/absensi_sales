<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CutiController extends Controller
{
    private function own(Leave $leave): void
    {
        abort_unless($leave->user_id === auth()->id() && $leave->isCuti(), 403);
    }

    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);

        return view('karyawan.cuti.index', [
            'year' => $year,
            'balances' => LeaveBalanceService::summary(auth()->user(), $year),
            'leaves' => Leave::with('leaveType')
                ->where('user_id', auth()->id())->where('type', 'annual')
                ->orderBy('start_date', 'desc')->paginate(15)->withQueryString(),
        ]);
    }

    public function create()
    {
        return view('karyawan.cuti.create', [
            'types' => LeaveType::active()->orderBy('id')->get(),
            'balances' => LeaveBalanceService::summary(auth()->user(), now()->year),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'leave_type_id' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:500',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);

        $type = LeaveType::active()->find($data['leave_type_id']);
        if (! $type) {
            return back()->withInput()->withErrors(['leave_type_id' => 'Jenis cuti tidak tersedia.']);
        }
        if ($type->requires_attachment && ! $request->hasFile('attachment')) {
            return back()->withInput()->withErrors(['attachment' => "{$type->name} wajib melampirkan bukti."]);
        }

        $days = LeaveBalanceService::workingDays($data['start_date'], $data['end_date']);
        $error = LeaveBalanceService::validate(auth()->user(), $type, $data['start_date'], $data['end_date'], $days);
        if ($error) {
            return back()->withInput()->withErrors(['start_date' => $error]);
        }

        $path = $request->hasFile('attachment')
            ? $request->file('attachment')->store('leave-attachments', 'supabase')
            : null;

        $leave = Leave::create([
            'user_id' => auth()->id(),
            'leave_type_id' => $type->id,
            'type' => 'annual',
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'days' => $days,
            'reason' => $data['reason'],
            'attachment' => $path,
            'status' => 'pending',
        ]);

        AuditLog::log('cuti_requested', 'Leave', $leave->id);

        return redirect()->route('karyawan.cuti.index')->with('success', 'Cuti berhasil diajukan');
    }

    public function show(Leave $leave)
    {
        $this->own($leave);
        $leave->load('leaveType', 'approver', 'user');

        return view('karyawan.cuti.show', compact('leave'));
    }

    public function destroy(Leave $leave)
    {
        $this->own($leave);
        abort_unless($leave->isPending(), 403);

        if ($leave->attachment) {
            Storage::disk('supabase')->delete($leave->attachment);
        }
        $leave->delete();
        AuditLog::log('cuti_deleted', 'Leave', $leave->id);

        return redirect()->route('karyawan.cuti.index')->with('success', 'Pengajuan cuti dihapus');
    }
}
