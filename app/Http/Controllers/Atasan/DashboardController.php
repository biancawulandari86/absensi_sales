<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Services\PerformanceScore;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use App\Models\Visit;
use App\Services\DashboardInsights;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardInsights $insights)
    {
        $request->validate(['period' => 'nullable|in:week,month', 'offset' => 'nullable|integer']);

        $team = User::where('supervisor_id', auth()->id())->orderBy('name')->get(['id', 'name', 'employee_id']);
        $teamIds = $team->pluck('id');

        [$rows, $counts] = $insights->todayStatus($team);

        // Menunggu persetujuan bawahan (izin + cuti)
        $pending = Leave::whereIn('user_id', $teamIds)->where('status', 'pending');
        $pendingIzin = (clone $pending)->where('type', '!=', 'annual')->count();
        $pendingCuti = (clone $pending)->where('type', 'annual')->count();
        $pendingList = (clone $pending)->with('user', 'leaveType')->orderBy('created_at')->take(6)->get();

        // Status kerja koordinator sendiri (untuk tombol aksi check-in / kunjungan)
        $myAttendance = Attendance::where('user_id', auth()->id())->whereDate('date', today())->first();
        $myOngoing = Visit::with('customer')->where('user_id', auth()->id())->where('status', 'ongoing')->first();

        $insight = $insights->build($team, $request->input('period', 'week'), (int) $request->input('offset', 0));

        $kinerja = app(PerformanceScore::class)->build((clone $team)->push(auth()->user()), (int) request('kpi', 0));

        return view('atasan.dashboard', compact('kinerja', 'insight', 'rows', 'counts', 'pendingIzin', 'pendingCuti', 'pendingList', 'myAttendance', 'myOngoing'));
    }
}
