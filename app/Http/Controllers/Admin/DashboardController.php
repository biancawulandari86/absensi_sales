<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PerformanceScore;
use App\Models\FuelClaim;
use App\Models\Leave;
use App\Models\Payroll;
use App\Services\DashboardInsights;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardInsights $insights)
    {
        $request->validate(['period' => 'nullable|in:week,month', 'offset' => 'nullable|integer']);

        $today = Carbon::today();
        $sales = DashboardInsights::allSales();

        [$rows, $counts] = $insights->todayStatus($sales);

        // Menunggu persetujuan (izin + cuti)
        $pendingIzin = Leave::where('status', 'pending')->where('type', '!=', 'annual')->count();
        $pendingCuti = Leave::where('status', 'pending')->where('type', 'annual')->count();
        $pendingList = Leave::with('user', 'leaveType')->where('status', 'pending')
            ->orderBy('created_at')->take(6)->get();

        $pendingBbm = FuelClaim::where('status', 'pending')->count();

        $monthlyPayroll = Payroll::where('period', Carbon::now()->format('Y-m'))->sum('total_salary');

        $insight = $insights->build($sales, $request->input('period', 'week'), (int) $request->input('offset', 0));

        $kinerja = app(PerformanceScore::class)->build(\App\Models\User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(['id', 'name']), (int) request('kpi', 0));

        return view('admin.dashboard', compact('kinerja', 'insight', 'rows', 'counts', 'pendingIzin', 'pendingCuti', 'pendingList', 'pendingBbm', 'monthlyPayroll'));
    }
}
