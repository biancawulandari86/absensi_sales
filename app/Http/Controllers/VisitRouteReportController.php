<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DailyRouteReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Laporan rute harian per sales. Dipakai 3 role: admin (semua sales), atasan (bawahan), karyawan (diri sendiri). */
class VisitRouteReportController extends Controller
{
    public function __construct(protected DailyRouteReport $report) {}

    public function __invoke(Request $request)
    {
        $prefix = explode('.', (string) $request->route()->getName())[0];
        abort_unless(in_array($prefix, ['admin', 'atasan', 'karyawan'], true), 404);

        $request->validate([
            'user_id' => 'nullable|integer',
            'date' => 'nullable|date',
            'format' => 'nullable|in:pdf',
        ]);

        $date = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : Carbon::today()->toDateString();

        $employees = collect();
        if ($prefix === 'admin') {
            $employees = User::whereHas('role', fn ($q) => $q->where('name', 'karyawan'))->orderBy('name')->get(['id', 'name', 'employee_id']);
        } elseif ($prefix === 'atasan') {
            $employees = User::where('supervisor_id', auth()->id())->orderBy('name')->get(['id', 'name', 'employee_id']);
        }

        if ($prefix === 'karyawan') {
            $sales = auth()->user();
        } else {
            $sales = $request->filled('user_id') ? $employees->firstWhere('id', (int) $request->user_id) : null;
            abort_if($request->filled('user_id') && !$sales, 403);
        }

        $data = $sales ? $this->report->build($sales->id, $date) : null;

        if ($data && $request->input('format') === 'pdf') {
            return Pdf::loadView('reports.route-pdf', ['data' => $data, 'sales' => $sales, 'date' => $date])
                ->setPaper('a4', 'landscape')
                ->download('laporan-rute-' . \Illuminate\Support\Str::slug($sales->name) . '-' . $date . '.pdf');
        }

        return view('visits.route-report', compact('data', 'sales', 'date', 'employees', 'prefix'));
    }
}
