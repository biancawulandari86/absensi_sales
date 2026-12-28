<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\PerformanceScore;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\Visit;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd = Carbon::now()->endOfMonth();

        $todayAttendance = Attendance::where('user_id', $user->id)->whereDate('date', $today)->first();
        $todayLeave = Leave::approvedMap([$user->id], $today, $today)[$user->id][$today->toDateString()] ?? null;
        $ongoing = Visit::with('customer')->where('user_id', $user->id)->where('status', 'ongoing')->first();

        $stats = [
            'days' => Attendance::where('user_id', $user->id)->whereBetween('date', [$monthStart, $monthEnd])->whereNotNull('check_in')->count(),
            'visits_today' => Visit::where('user_id', $user->id)->whereDate('visit_date', $today)->count(),
            'visits_month' => Visit::where('user_id', $user->id)->whereBetween('visit_date', [$monthStart, $monthEnd])->count(),
            'pending' => Leave::where('user_id', $user->id)->where('status', 'pending')->count(),
        ];

        $balances = LeaveBalanceService::summary($user, $today->year);

        // Riwayat 7 hari terakhir + jumlah kunjungan per hari
        $recent = Attendance::where('user_id', $user->id)->orderBy('date', 'desc')->take(7)->get();
        $visitsByDate = Visit::where('user_id', $user->id)
            ->whereIn('visit_date', $recent->map(fn ($a) => $a->date->toDateString())->all())
            ->selectRaw('visit_date, count(*) as total')->groupBy('visit_date')->pluck('total', 'visit_date')
            ->mapWithKeys(fn ($v, $k) => [Carbon::parse($k)->toDateString() => $v]);

        $announcements = Announcement::where('is_active', true)->latest()->orderByDesc('id')->take(10)->get();

        $kinerja = app(PerformanceScore::class)->build(collect([$user]), (int) request('kpi', 0));

        return view('karyawan.dashboard', compact('kinerja', 'announcements', 'todayAttendance', 'todayLeave', 'ongoing', 'stats', 'balances', 'recent', 'visitsByDate'));
    }
}
