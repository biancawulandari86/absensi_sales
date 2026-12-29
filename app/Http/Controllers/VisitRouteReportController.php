<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DailyRouteReport;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Services\StaticMapImage;
use App\Support\PdfFooter;

/** Laporan rute harian per sales. Dipakai 3 role: admin (semua sales), koordinator (bawahan), sales (diri sendiri). */
class VisitRouteReportController extends Controller
{
    public function __construct(protected DailyRouteReport $report, protected StaticMapImage $map) {}

    public function __invoke(Request $request)
    {
        $routeName = (string) $request->route()->getName();
        // atasan.saya.* = laporan rute koordinator sendiri (seperti sales); atasan.* = laporan bawahan
        $prefix = str_starts_with($routeName, 'atasan.saya.') ? 'atasan.saya' : explode('.', $routeName)[0];
        abort_unless(in_array($prefix, ['admin', 'atasan', 'atasan.saya', 'karyawan'], true), 404);

        $request->validate([
            'user_id' => 'nullable|integer',
            'date' => 'nullable|date',
            'format' => 'nullable|in:pdf',
        ]);

        $date = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : Carbon::today()->toDateString();

        $employees = collect();
        if ($prefix === 'admin') {
            $employees = User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(['id', 'name', 'employee_id']);
        } elseif ($prefix === 'atasan') {
            $employees = User::where('supervisor_id', auth()->id())->orderBy('name')->get(['id', 'name', 'employee_id']);
        }

        if (in_array($prefix, ['karyawan', 'atasan.saya'], true)) {
            $sales = auth()->user();
        } else {
            $sales = $request->filled('user_id') ? $employees->firstWhere('id', (int) $request->user_id) : null;
            abort_if($request->filled('user_id') && !$sales, 403);
        }

        $data = $sales ? $this->report->build($sales->id, $date) : null;

        if ($data && $request->input('format') === 'pdf') {
            $map = $this->map->render($data['map_points'], 1100, 250);
            $pdf = Pdf::loadView('reports.route-pdf', [
                'data' => $data, 'sales' => $sales, 'date' => $date,
                'map' => $map, 'map_error' => $map ? null : $this->map->error,
            ])->setPaper('a4', 'landscape');
            PdfFooter::apply($pdf, 'Laporan Rute - ' . $sales->name);

            return $pdf->download('laporan-rute-' . \Illuminate\Support\Str::slug($sales->name) . '-' . $date . '.pdf');
        }

        return view('visits.route-report', compact('data', 'sales', 'date', 'employees', 'prefix'));
    }
}
