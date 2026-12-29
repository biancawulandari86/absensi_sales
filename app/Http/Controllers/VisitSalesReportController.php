<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\VisitSalesReport;
use App\Support\PdfFooter;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** PDF kunjungan per sales untuk rentang tanggal. Role: admin (semua sales), koordinator (bawahan), sales / atasan.saya (diri sendiri). */
class VisitSalesReportController extends Controller
{
    public const MAX_DAYS = 31;

    public function __construct(protected VisitSalesReport $report) {}

    public function __invoke(Request $request)
    {
        $routeName = (string) $request->route()->getName();
        $prefix = str_starts_with($routeName, 'atasan.saya.') ? 'atasan.saya' : explode('.', $routeName)[0];
        abort_unless(in_array($prefix, ['admin', 'atasan', 'atasan.saya', 'karyawan'], true), 404);

        $request->validate([
            'user_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $to = $request->filled('to') ? Carbon::parse($request->to)->startOfDay() : Carbon::today();
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : $to->copy()->startOfMonth();
        abort_if($from->gt($to), 422, 'Tanggal "dari" harus sebelum "sampai".');
        abort_if($from->diffInDays($to) > self::MAX_DAYS - 1, 422, 'Rentang maksimal ' . self::MAX_DAYS . ' hari.');

        if (in_array($prefix, ['karyawan', 'atasan.saya'], true)) {
            $sales = auth()->user();
        } else {
            $pool = $prefix === 'admin'
                ? User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))
                : User::where('supervisor_id', auth()->id());
            abort_unless($request->filled('user_id'), 422, 'Pilih sales dulu.');
            $sales = $pool->whereKey((int) $request->user_id)->first();
            abort_unless($sales, 403);
        }

        $data = $this->report->build($sales, $from->toDateString(), $to->toDateString());

        $pdf = Pdf::loadView('reports.visit-sales-pdf', compact('data', 'sales', 'from', 'to'))->setPaper('a4', 'portrait');
        PdfFooter::apply($pdf, 'Laporan Kunjungan - ' . $sales->name);

        return $pdf->download('laporan-kunjungan-' . Str::slug($sales->name) . '-' . $from->toDateString() . '_' . $to->toDateString() . '.pdf');
    }
}
