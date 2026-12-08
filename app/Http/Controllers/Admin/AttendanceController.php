<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Services\RouteBuilder;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function __construct(protected RouteBuilder $routeBuilder) {}

    public function index(Request $request)
    {
        $query = Attendance::with('user');

        // Filter by date
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        // Filter by user
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $attendances = $query->orderBy('date', 'desc')->paginate(20);

        // Dropdown Employee di filter (sebelumnya kosong)
        $employees = User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(['id', 'name', 'employee_id']);

        // Izin approved: panel tanggal terpilih (default hari ini) + badge di baris tabel
        $izinDate = \Carbon\Carbon::parse($request->input('date') ?: today());
        $onLeave = \App\Models\Leave::approvedMap($request->filled('user_id') ? [$request->user_id] : null, $izinDate, $izinDate);
        $dates = $attendances->getCollection()->pluck('date');
        $rowLeaves = $dates->isEmpty() ? [] : \App\Models\Leave::approvedMap($attendances->getCollection()->pluck('user_id'), $dates->min(), $dates->max());

        return view('admin.attendances.index', compact('attendances', 'employees', 'izinDate', 'onLeave', 'rowLeaves'));
    }

    public function show(Attendance $attendance)
    {
        $attendance->load('user');
        $route = $this->routeBuilder->forDay($attendance->user_id, $attendance->date);

        return view('admin.attendances.show', compact('attendance', 'route'));
    }
}
