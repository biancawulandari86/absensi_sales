<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Data laporan kunjungan satu sales untuk rentang tanggal: ringkasan + per hari (tabel kunjungan + gambar peta rute).
 * Peta dibatasi (jumlah + waktu) supaya PDF tidak kena batas waktu fungsi Vercel.
 */
class VisitSalesReport
{
    public function __construct(protected RouteBuilder $routes, protected StaticMapImage $map) {}

    public function build(User $sales, string $from, string $to): array
    {
        $visits = Visit::with(['customer', 'customerAddress'])
            ->where('user_id', $sales->id)
            ->whereDate('visit_date', '>=', $from)
            ->whereDate('visit_date', '<=', $to)
            ->orderBy('check_in_at')
            ->get();

        $maxMaps = (int) config('services.static_map.max_maps', 5);
        $budget = (float) config('services.static_map.budget_seconds', 12);
        $t0 = microtime(true);
        $mapsMade = 0;
        $mapsSkipped = 0;
        $mapError = null;

        // Jam kerja per tanggal (absensi), dipakai di total + judul tiap hari.
        $work = Attendance::where('user_id', $sales->id)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->get(['date', 'work_duration'])
            ->groupBy(fn ($a) => $a->date->toDateString())
            ->map(fn ($rows) => (int) $rows->sum('work_duration'));

        $days = [];
        foreach ($visits->groupBy(fn ($v) => $v->visit_date->toDateString())->sortKeys() as $date => $dayVisits) {
            $route = $this->routes->forDay($sales->id, $date);
            $labels = collect($route['points'])->whereNotNull('visit_id')->pluck('label', 'visit_id');

            $hasGps = $dayVisits->contains(fn ($v) => $v->check_in_latitude !== null);
            $map = null;
            if ($hasGps) {
                if ($mapsMade < $maxMaps && (microtime(true) - $t0) < $budget) {
                    $map = $this->map->render($route['points']);
                    $mapsMade++;
                    if (! $map) {
                        $mapError = $mapError ?: $this->map->error;
                    }
                } else {
                    $mapsSkipped++;
                }
            }

            $days[] = [
                'date' => Carbon::parse($date),
                'visits' => $dayVisits->values(),
                'labels' => $labels,
                'map' => $map,
                'distance_text' => $route['distance_text'] ?? '-',
                'minutes' => (int) $dayVisits->sum('duration_minutes'),
                'work_minutes' => $work->get($date, 0),
            ];
        }

        if ($mapsSkipped) {
            Log::info("VisitSalesReport: {$mapsSkipped} hari tanpa peta (batas jumlah/waktu).");
        }

        return [
            'days' => $days,
            'maps_skipped' => $mapsSkipped,
            'map_error' => $mapError,
            'totals' => [
                'total' => $visits->count(),
                'done' => $visits->where('status', 'done')->count(),
                'ongoing' => $visits->where('status', 'ongoing')->count(),
                'off' => $visits->where('is_off_location', true)->count(),
                'forgot' => $visits->whereNotNull('close_type')->count(),
                'customers' => $visits->pluck('customer_id')->unique()->count(),
                'minutes' => (int) $visits->sum('duration_minutes'),
                'days' => count($days),
                'work_minutes' => (int) $work->sum(),
                // Dokter aktif = dokter unik yang dikunjungi pada periode; pembanding = dokter aktif milik sales.
                'registered' => Customer::where('user_id', $sales->id)->where('is_active', true)->count(),
            ],
        ];
    }
}
