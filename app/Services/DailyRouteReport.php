<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Visit;
use App\Support\Geo;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Laporan rute harian satu sales: check-in kerja (A) -> kunjungan 1..n -> check-out kerja.
 * Jarak per ruas = jarak jalan dari OSRM (server). OSRM gagal = garis lurus x faktor, ditandai estimasi.
 * Waktu: tempuh nyata (check-out sebelumnya -> check-in berikutnya) + durasi di lokasi customer.
 * Kunjungan tertutup paksa (lupa check-out) tidak dihitung waktunya.
 */
class DailyRouteReport
{
    public function build(int $userId, $date): array
    {
        $date = Carbon::parse($date)->toDateString();

        $attendance = Attendance::where('user_id', $userId)->whereDate('date', $date)->first();
        $visits = Visit::with('customer')
            ->where('user_id', $userId)
            ->whereDate('visit_date', $date)
            ->orderBy('check_in_at')
            ->get();

        $stops = [];

        if ($attendance && $attendance->check_in_latitude !== null && $attendance->check_in) {
            $at = Carbon::parse($date . ' ' . $attendance->getRawOriginal('check_in'));
            $stops[] = [
                'type' => 'start', 'title' => 'Check-in kerja', 'sub' => $attendance->check_in_address,
                'lat' => (float) $attendance->check_in_latitude, 'lng' => (float) $attendance->check_in_longitude,
                'arrive' => $at, 'depart' => $at, 'visit' => null, 'forced' => false, 'ongoing' => false,
            ];
        }

        foreach ($visits as $v) {
            if ($v->check_in_latitude === null) {
                continue;
            }
            $stops[] = [
                'type' => $v->is_off_location ? 'off' : 'visit',
                'title' => $v->place_label,
                'sub' => $v->purpose_label,
                'lat' => (float) $v->check_in_latitude, 'lng' => (float) $v->check_in_longitude,
                'arrive' => $v->check_in_at, 'depart' => $v->check_out_at,
                'visit' => $v, 'forced' => $v->wasForceClosed(), 'ongoing' => $v->isOngoing(),
            ];
        }

        if ($attendance && $attendance->check_out && $attendance->check_out_latitude !== null) {
            $at = Carbon::parse($date . ' ' . $attendance->getRawOriginal('check_out'));
            $stops[] = [
                'type' => 'end', 'title' => 'Check-out kerja', 'sub' => $attendance->check_out_address,
                'lat' => (float) $attendance->check_out_latitude, 'lng' => (float) $attendance->check_out_longitude,
                'arrive' => $at, 'depart' => $at, 'visit' => null, 'forced' => false, 'ongoing' => false,
            ];
        }

        $legs = $this->roadLegs($stops);
        $factor = (float) config('services.osrm.fallback_factor', 1.3);
        $rows = [];
        $tot = ['distance_m' => 0, 'drive_min' => 0, 'travel_min' => 0, 'dwell_min' => 0, 'estimated' => false];

        foreach ($stops as $i => $s) {
            $row = [
                'label' => $i < 26 ? chr(65 + $i) : (string) ($i + 1),
                'type' => $s['type'], 'title' => $s['title'], 'sub' => $s['sub'],
                'lat' => $s['lat'], 'lng' => $s['lng'],
                'arrive' => $s['arrive'], 'depart' => $s['depart'],
                'visit_id' => $s['visit']?->id,
                'forced' => $s['forced'], 'ongoing' => $s['ongoing'],
                'close_label' => $s['visit']?->close_label,
                'leg_m' => null, 'leg_estimated' => false, 'drive_min' => null, 'travel_min' => null, 'dwell_min' => null,
            ];

            if ($i > 0) {
                $prev = $stops[$i - 1];
                $leg = $legs[$i - 1] ?? null;
                if ($leg) {
                    $row['leg_m'] = (int) round($leg['distance']);
                    $row['drive_min'] = $leg['duration'] !== null ? (int) round($leg['duration'] / 60) : null;
                } else {
                    $straight = Geo::distance($prev['lat'], $prev['lng'], $s['lat'], $s['lng']);
                    $row['leg_m'] = (int) round($straight * $factor);
                    $row['leg_estimated'] = true;
                    $tot['estimated'] = true;
                }
                $tot['distance_m'] += $row['leg_m'];
                $tot['drive_min'] += $row['drive_min'] ?? 0;

                // Waktu tempuh nyata: hanya bila titik sebelumnya punya jam keluar yang sah
                if ($prev['depart'] && !$prev['forced'] && $s['arrive']->gte($prev['depart'])) {
                    $row['travel_min'] = (int) $prev['depart']->diffInMinutes($s['arrive']);
                    $tot['travel_min'] += $row['travel_min'];
                }
            }

            if ($s['visit'] && !$s['forced'] && $s['depart']) {
                $row['dwell_min'] = (int) ($s['visit']->duration_minutes ?? $s['arrive']->diffInMinutes($s['depart']));
                $tot['dwell_min'] += $row['dwell_min'];
            }

            $rows[] = $row;
        }

        $first = $stops[0]['arrive'] ?? null;
        $last = null;
        foreach (array_reverse($stops) as $s) {
            if ($s['depart']) { $last = $s['depart']; break; }
        }

        return [
            'date' => $date,
            'rows' => $rows,
            'visit_count' => $visits->count(),
            'forced_count' => $visits->filter->wasForceClosed()->count(),
            'totals' => $tot + [
                'span_min' => $first && $last && $last->gte($first) ? (int) $first->diffInMinutes($last) : null,
            ],
            'map_points' => array_map(fn ($r) => [
                'label' => $r['label'], 'type' => $r['type'], 'title' => $r['title'], 'sub' => $r['sub'],
                'lat' => $r['lat'], 'lng' => $r['lng'],
                'time' => $r['arrive']->format('H:i') . ($r['depart'] && $r['depart']->ne($r['arrive']) ? ' - ' . $r['depart']->format('H:i') : ''),
            ], $rows),
        ];
    }

    /**
     * Jarak + durasi jalan per ruas dari OSRM (satu request untuk semua titik).
     * @return array<int,array{distance:float,duration:?float}>|array  [] bila gagal
     */
    protected function roadLegs(array $stops): array
    {
        if (count($stops) < 2) {
            return [];
        }

        $coords = implode(';', array_map(fn ($s) => round($s['lng'], 6) . ',' . round($s['lat'], 6), $stops));
        $key = 'osrm_legs_' . md5($coords);

        try {
            $cached = Cache::get($key);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable $e) {
            // cache gagal: lanjut tanpa cache
        }

        try {
            $base = rtrim((string) config('services.osrm.url'), '/');
            $res = Http::timeout((int) config('services.osrm.timeout', 6))
                ->acceptJson()
                ->get("{$base}/route/v1/driving/{$coords}", ['overview' => 'false', 'steps' => 'false']);

            $legs = $res->json('routes.0.legs');
            if (!$res->ok() || $res->json('code') !== 'Ok' || !is_array($legs) || count($legs) !== count($stops) - 1) {
                return [];
            }

            $out = array_map(fn ($l) => [
                'distance' => (float) ($l['distance'] ?? 0),
                'duration' => isset($l['duration']) ? (float) $l['duration'] : null,
            ], $legs);

            try {
                Cache::put($key, $out, now()->addDays(30));
            } catch (\Throwable $e) {
                // abaikan
            }

            return $out;
        } catch (\Throwable $e) {
            Log::warning('OSRM laporan rute gagal: ' . $e->getMessage());

            return [];
        }
    }

    public static function minutesText(?int $m): string
    {
        if ($m === null) {
            return '-';
        }

        return $m >= 60 ? intdiv($m, 60) . 'j ' . ($m % 60) . 'm' : $m . ' m';
    }
}
