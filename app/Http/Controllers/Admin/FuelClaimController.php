<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Exports\ReportExport;
use App\Models\AuditLog;
use App\Models\FuelClaim;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\FuelAuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Support\PdfFooter;

/** Klaim BBM: review + ACC admin, dan audit km vs liter per kendaraan. */
class FuelClaimController extends Controller
{
    public function __construct(protected FuelAuditService $audit) {}

    public function index(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:' . implode(',', array_keys(FuelClaim::STATUSES)),
            'user_id' => 'nullable|integer',
            'vehicle_id' => 'nullable|integer',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $claims = FuelClaim::with(['user', 'vehicle'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
            ->when($request->filled('vehicle_id'), fn ($q) => $q->where('vehicle_id', $request->vehicle_id))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('claim_date', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('claim_date', '<=', $request->to))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->orderByDesc('claim_date')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $pending = FuelClaim::where('status', 'pending')->count();
        $users = User::whereIn('id', FuelClaim::select('user_id'))->orderBy('name')->get(['id', 'name']);
        $vehicles = Vehicle::orderBy('plate')->get(['id', 'plate', 'name']);

        return view('admin.bbm.index', compact('claims', 'pending', 'users', 'vehicles'));
    }

    public function show(FuelClaim $claim)
    {
        $claim->load(['user', 'vehicle', 'reviewer']);
        $analysis = $this->audit->analyzeClaim($claim);

        return view('admin.bbm.show', compact('claim', 'analysis'));
    }

    public function approve(Request $request, FuelClaim $claim)
    {
        $data = $request->validate([
            'odometer_km' => 'required|integer|min:0|max:9999999',
            'review_note' => 'nullable|string|max:500',
        ]);

        if (!$claim->isPending()) {
            return back()->with('error', 'Klaim ini sudah diproses.');
        }

        $odo = (int) $data['odometer_km'];
        $conflict = FuelClaim::where('vehicle_id', $claim->vehicle_id)
            ->where('status', 'approved')
            ->where('id', '!=', $claim->id)
            ->where(function ($q) use ($odo, $claim) {
                $q->where(fn ($w) => $w->where('odometer_km', '>=', $odo)->whereDate('claim_date', '<', $claim->claim_date->toDateString()))
                  ->orWhere(fn ($w) => $w->where('odometer_km', '<=', $odo)->whereDate('claim_date', '>', $claim->claim_date->toDateString()));
            })
            ->exists();
        if ($conflict) {
            return back()->withInput()->with('error', 'Odometer bentrok dengan urutan klaim yang sudah disetujui (odometer harus naik mengikuti tanggal). Periksa angka odometer.');
        }

        $old = $claim->toArray();
        $claim->update([
            'odometer_km' => $odo,
            'status' => 'approved',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $data['review_note'] ?? null,
        ]);
        AuditLog::log('fuel_claim_approve', 'FuelClaim', $claim->id, $old, $claim->fresh()->toArray());

        return redirect()->route('admin.bbm.show', $claim)->with('success', 'Klaim disetujui.');
    }

    public function reject(Request $request, FuelClaim $claim)
    {
        $data = $request->validate(
            ['review_note' => 'required|string|min:3|max:500'],
            ['review_note.required' => 'Alasan penolakan wajib diisi.']
        );

        if (!$claim->isPending()) {
            return back()->with('error', 'Klaim ini sudah diproses.');
        }

        $old = $claim->toArray();
        $claim->update([
            'status' => 'rejected',
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $data['review_note'],
        ]);
        AuditLog::log('fuel_claim_reject', 'FuelClaim', $claim->id, $old, $claim->fresh()->toArray());

        return redirect()->route('admin.bbm.show', $claim)->with('success', 'Klaim ditolak.');
    }

    /** Audit km vs liter per kendaraan, periode bebas (default bulan berjalan). */
    public function audit(Request $request)
    {
        [$from, $to, $tooLong, $rows] = $this->buildAudit($request);

        $users = User::whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(['id', 'name']);
        $tolerance = FuelAuditService::tolerancePct();

        return view('admin.bbm.audit', [
            'rows' => $rows, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'users' => $users, 'tolerance' => $tolerance, 'tooLong' => $tooLong,
        ]);
    }

    /** Unduh audit (Excel / PDF), filter sama dengan halaman audit. */
    public function auditExport(Request $request)
    {
        $request->validate(['format' => 'nullable|in:xlsx,pdf']);
        [$from, $to, $tooLong, $rows] = $this->buildAudit($request);

        if ($tooLong) {
            return back()->withErrors(['to' => 'Rentang maksimal 92 hari. Persempit periode.']);
        }
        if (empty($rows)) {
            return back()->withErrors(['to' => 'Tidak ada klaim disetujui di periode ini.']);
        }

        $tolerance = FuelAuditService::tolerancePct();
        $name = 'audit-bbm-' . $from->format('Y-m-d') . '-to-' . $to->format('Y-m-d');

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.fuel-audit-pdf', compact('rows', 'from', 'to', 'tolerance'))->setPaper('a4', 'landscape');
            PdfFooter::apply($pdf, 'Audit Km vs Liter BBM');

            return $pdf->download($name . '.pdf');
        }

        $flagText = fn (array $flags) => collect($flags)->map(fn ($f) => (['red' => 'MERAH', 'amber' => 'KUNING'][$f['level']] ?? 'INFO') . ': ' . $f['text'])->implode(' | ');
        $data = array_map(fn ($r) => [
            $r['vehicle']->plate,
            $r['vehicle']->user?->name ?? '-',
            $r['vehicle']->km_per_liter,
            $r['claims'],
            $r['total_amount'],
            $r['odo_km'] ?? '-',
            $r['gps_km'] !== null ? round($r['gps_km'], 1) . ($r['gps_estimated'] ? ' (est.)' : '') : '-',
            $r['liters_expected'] !== null ? round($r['liters_expected'], 2) : '-',
            $r['liters_bought'] !== null ? round($r['liters_bought'], 2) : '-',
            $r['liters_diff_pct'] !== null ? round($r['liters_diff_pct'], 1) : '-',
            $flagText($r['flags']),
        ], $rows);

        return Excel::download(new ReportExport(
            ['Plat', 'Pemakai', 'Km/L', 'Klaim', 'Total (Rp)', 'Km odometer', 'Km GPS', 'Liter wajar', 'Liter nota', 'Selisih %', 'Catatan'],
            $data
        ), $name . '.xlsx');
    }

    /** Hitung baris audit per kendaraan. Return [from, to, tooLong, rows]. */
    protected function buildAudit(Request $request): array
    {
        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'user_id' => 'nullable|integer',
        ]);

        $from = $request->filled('from') ? Carbon::parse($request->from) : Carbon::today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : Carbon::today();
        $tooLong = $from->diffInDays($to) + 1 > 92;

        $rows = [];
        if (!$tooLong) {
            $vehicles = Vehicle::with('user')
                ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
                ->whereHas('claims', fn ($q) => $q->where('status', 'approved')
                    ->whereDate('claim_date', '>=', $from->toDateString())
                    ->whereDate('claim_date', '<=', $to->toDateString()))
                ->orderBy('plate')->get();

            foreach ($vehicles as $v) {
                if ($row = $this->audit->analyzeVehiclePeriod($v, $from, $to)) {
                    $rows[] = $row;
                }
            }
        }

        return [$from, $to, $tooLong, $rows];
    }

    /** Rekap total klaim BBM per sales/atasan per minggu atau per bulan. */
    public function recap(Request $request)
    {
        $d = $this->buildRecap($request);
        $users = User::whereIn('id', FuelClaim::select('user_id'))->orderBy('name')->get(['id', 'name']);

        return view('admin.bbm.recap', $d + ['users' => $users]);
    }

    /** Unduh rekap (Excel / PDF), filter sama dengan halaman rekap. */
    public function recapExport(Request $request)
    {
        $request->validate(['format' => 'nullable|in:xlsx,pdf']);
        $d = $this->buildRecap($request);

        if ($d['tooLong']) {
            return back()->withErrors(['to' => 'Rentang maksimal 366 hari. Persempit periode.']);
        }
        if (empty($d['rows'])) {
            return back()->withErrors(['to' => 'Tidak ada klaim di periode ini.']);
        }

        $name = 'rekap-bbm-' . $d['period'] . '-' . $d['from'] . '-to-' . $d['to'];

        if ($request->input('format') === 'pdf') {
            $pdf = Pdf::loadView('reports.fuel-recap-pdf', $d)->setPaper('a4', 'portrait');
            PdfFooter::apply($pdf, 'Rekap Klaim BBM');

            return $pdf->download($name . '.pdf');
        }

        $data = array_map(fn ($r) => [
            $r['label'], $r['user'], $r['role'], $r['claims'], $r['liters'], $r['total'], $r['pending_claims'], $r['pending_total'],
        ], $d['rows']);

        return Excel::download(new ReportExport(
            ['Periode', 'Nama', 'Peran', 'Klaim disetujui', 'Liter', 'Total disetujui (Rp)', 'Klaim menunggu', 'Total menunggu (Rp)'],
            $data
        ), $name . '.xlsx');
    }

    /** Kelompokkan klaim per periode (minggu Senin-Minggu / bulan kalender) per pemakai. Ditolak tidak dihitung. */
    protected function buildRecap(Request $request): array
    {
        $request->validate([
            'period' => 'nullable|in:week,month',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'user_id' => 'nullable|integer',
        ]);

        $period = $request->input('period', 'month');
        $from = $request->filled('from') ? Carbon::parse($request->from) : Carbon::today()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->to) : Carbon::today();
        $tooLong = $from->diffInDays($to) + 1 > 366;

        $groups = [];
        if (! $tooLong) {
            $claims = FuelClaim::with('user.role')
                ->whereIn('status', ['approved', 'pending'])
                ->whereDate('claim_date', '>=', $from->toDateString())
                ->whereDate('claim_date', '<=', $to->toDateString())
                ->when($request->filled('user_id'), fn ($q) => $q->where('user_id', $request->user_id))
                ->get();

            foreach ($claims as $c) {
                $date = Carbon::parse($c->claim_date);
                $start = $period === 'week' ? $date->copy()->startOfWeek() : $date->copy()->startOfMonth();
                $key = $start->toDateString() . '|' . $c->user_id;
                $groups[$key] ??= [
                    'start' => $start->toDateString(),
                    'label' => $period === 'week'
                        ? $start->translatedFormat('d M') . ' - ' . $start->copy()->endOfWeek()->translatedFormat('d M Y')
                        : $start->translatedFormat('F Y'),
                    'user' => $c->user?->name ?? '-',
                    'role' => $c->user?->role?->name === 'atasan' ? 'Koordinator' : 'Sales',
                    'claims' => 0, 'liters' => 0.0, 'total' => 0.0, 'pending_claims' => 0, 'pending_total' => 0.0,
                ];
                if ($c->status === 'approved') {
                    $groups[$key]['claims']++;
                    $groups[$key]['liters'] += (float) $c->liters;
                    $groups[$key]['total'] += (float) $c->total_amount;
                } else {
                    $groups[$key]['pending_claims']++;
                    $groups[$key]['pending_total'] += (float) $c->total_amount;
                }
            }
        }

        $rows = array_values($groups);
        usort($rows, fn ($a, $b) => [$b['start'], $a['user']] <=> [$a['start'], $b['user']]);

        $totals = [
            'claims' => array_sum(array_column($rows, 'claims')),
            'liters' => array_sum(array_column($rows, 'liters')),
            'total' => array_sum(array_column($rows, 'total')),
            'pending_claims' => array_sum(array_column($rows, 'pending_claims')),
            'pending_total' => array_sum(array_column($rows, 'pending_total')),
        ];

        return [
            'period' => $period, 'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'tooLong' => $tooLong, 'rows' => $rows, 'totals' => $totals,
        ];
    }

    public function tolerance(Request $request)
    {
        $data = $request->validate(['fuel_tolerance_pct' => 'required|numeric|min:0|max:100']);
        Setting::set('fuel_tolerance_pct', $data['fuel_tolerance_pct'], 'string');
        AuditLog::log('fuel_tolerance_update', 'Setting', null, null, ['fuel_tolerance_pct' => $data['fuel_tolerance_pct']]);

        return back()->with('success', 'Toleransi audit disimpan.');
    }
}
