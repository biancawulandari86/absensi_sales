<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LeaveType;
use Illuminate\Http\Request;

class LeaveTypeController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:100',
            'quota_days' => 'nullable|integer|min:0|max:365',
            'requires_attachment' => 'nullable|boolean',
            'is_active' => 'nullable|boolean',
        ];
    }

    public function index()
    {
        return view('admin.settings.leave-types', [
            'types' => LeaveType::withCount('leaves')->orderBy('id')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $type = LeaveType::create([
            'name' => $data['name'],
            'quota_days' => $data['quota_days'] ?? null,
            'requires_attachment' => $request->boolean('requires_attachment'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        AuditLog::log('leave_type_created', 'LeaveType', $type->id);

        return redirect()->route('admin.leave-types.index')->with('success', 'Jenis cuti ditambah');
    }

    public function update(Request $request, LeaveType $leaveType)
    {
        $data = $request->validate($this->rules());
        $leaveType->update([
            'name' => $data['name'],
            'quota_days' => $data['quota_days'] ?? null,
            'requires_attachment' => $request->boolean('requires_attachment'),
            'is_active' => $request->boolean('is_active'),
        ]);
        AuditLog::log('leave_type_updated', 'LeaveType', $leaveType->id);

        return redirect()->route('admin.leave-types.index')->with('success', 'Jenis cuti disimpan');
    }

    public function destroy(LeaveType $leaveType)
    {
        if ($leaveType->leaves()->exists()) {
            return back()->with('error', 'Jenis cuti sudah dipakai pengajuan. Nonaktifkan saja, jangan hapus.');
        }
        $leaveType->delete();
        AuditLog::log('leave_type_deleted', 'LeaveType', $leaveType->id);

        return redirect()->route('admin.leave-types.index')->with('success', 'Jenis cuti dihapus');
    }
}
