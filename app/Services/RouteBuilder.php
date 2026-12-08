<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Visit;
use App\Support\Geo;
use Carbon\Carbon;

/**
 * Susun titik rute sales dalam satu hari: check-in kerja (A) -> kunjungan -> check-out kerja.
 * Hasil dikirim ke Leaflet (resources/js/route-map.js) lewat <x-route-map>.
 */
class RouteBuilder
{
    public function forDay(int $userId, $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $points = [];

        $attendance = Attendance::where('user_id', $userId)->whereDate('date', $date)->first();
        $visits = Visit::with('customer')
            ->where('user_id', $userId)
            ->whereDate('visit_date', $date)
            ->orderBy('check_in_at')
            ->get();

        if ($attendance && $attendance->check_in_latitude !== null) {
            $points[] = [
                'type' => 'start',
                'title' => 'Check-in kerja',
                'sub' => $attendance->check_in_address,
                'time' => Carbon::parse($attendance->check_in)->format('H:i'),
                'lat' => (float) $attendance->check_in_latitude,
                'lng' => (float) $attendance->check_in_longitude,
            ];
        }

        foreach ($visits as $v) {
            $points[] = [
                'type' => $v->is_off_location ? 'off' : 'visit',
                'title' => $v->customer?->label ?? 'Customer',
                'sub' => $v->purpose_label,
                'time' => $v->check_in_at->format('H:i') . ($v->check_out_at ? ' - ' . $v->check_out_at->format('H:i') : ' (berjalan)'),
                'lat' => $v->check_in_latitude,
                'lng' => $v->check_in_longitude,
                'url' => null,
                'visit_id' => $v->id,
            ];
        }

        if ($attendance && $attendance->check_out && $attendance->check_out_latitude !== null) {
            $points[] = [
                'type' => 'end',
                'title' => 'Check-out kerja',
                'sub' => $attendance->check_out_address,
                'time' => Carbon::parse($attendance->check_out)->format('H:i'),
                'lat' => (float) $attendance->check_out_latitude,
                'lng' => (float) $attendance->check_out_longitude,
            ];
        }

        // Label A, B, C ...
        foreach ($points as $i => &$p) {
            $p['label'] = $i < 26 ? chr(65 + $i) : (string) ($i + 1);
        }
        unset($p);

        return [
            'points' => $points,
            'visit_count' => $visits->count(),
            'distance_m' => round($this->totalDistance($points)),
            'distance_text' => Geo::format($this->totalDistance($points)),
        ];
    }

    /** Peta kunjungan satu sales untuk rentang tanggal: pin bernomor urut waktu, tanpa garis (lintas hari tidak bermakna). */
    public function forVisits($visits): array
    {
        $points = [];
        foreach ($visits as $v) {
            if ($v->check_in_latitude === null) {
                continue;
            }
            $points[] = [
                'type' => $v->is_off_location ? 'off' : 'visit',
                'label' => (string) (count($points) + 1),
                'title' => $v->customer?->label ?? 'Customer',
                'sub' => $v->purpose_label . ($v->is_off_location ? ' · di luar radius' : ''),
                'time' => $v->check_in_at->translatedFormat('d M H:i') . ($v->check_out_at ? ' - ' . $v->check_out_at->format('H:i') : ' (berjalan)'),
                'lat' => (float) $v->check_in_latitude,
                'lng' => (float) $v->check_in_longitude,
            ];
        }

        return ['range' => true, 'points' => $points, 'visit_count' => count($points)];
    }

    /** Warna pin per sales (peta semua sales). Tampak jelas di tile terang + gelap. */
    public const PALETTE = ['#e5484d', '#4a90e2', '#059669', '#f59e0b', '#7c3aed', '#0891b2', '#db2777', '#65a30d', '#ea580c', '#4f46e5', '#0d9488', '#a16207'];

    /**
     * Peta semua sales satu hari: pin kunjungan, warna per sales, angka = urutan kunjungan sales itu.
     * $users = daftar sales terurut (warna stabil: urutan di daftar), Collection berisi id + name.
     */
    public function forDayMany($users, $date): array
    {
        $date = Carbon::parse($date)->toDateString();
        $users = collect($users)->values();
        $colors = $users->mapWithKeys(fn ($u, $i) => [$u->id => self::PALETTE[$i % count(self::PALETTE)]]);
        $names = $users->pluck('name', 'id');

        $visits = Visit::with('customer')
            ->whereIn('user_id', $users->pluck('id'))
            ->whereDate('visit_date', $date)
            ->orderBy('check_in_at')
            ->get();

        $points = [];
        $legend = [];
        $seq = [];
        foreach ($visits as $v) {
            if ($v->check_in_latitude === null) {
                continue;
            }
            $uid = $v->user_id;
            $seq[$uid] = ($seq[$uid] ?? 0) + 1;
            $legend[$uid] ??= ['user_id' => $uid, 'name' => $names[$uid] ?? '-', 'color' => $colors[$uid], 'count' => 0, 'off' => 0];
            $legend[$uid]['count']++;
            $legend[$uid]['off'] += $v->is_off_location ? 1 : 0;

            $points[] = [
                'type' => $v->is_off_location ? 'off' : 'visit',
                'label' => (string) $seq[$uid],
                'color' => $colors[$uid],
                'user_id' => $uid,
                'title' => $v->customer?->label ?? 'Customer',
                'sub' => ($names[$uid] ?? '-') . ' · ' . $v->purpose_label . ($v->is_off_location ? ' · di luar radius' : ''),
                'time' => $v->check_in_at->format('H:i') . ($v->check_out_at ? ' - ' . $v->check_out_at->format('H:i') : ' (berjalan)'),
                'lat' => (float) $v->check_in_latitude,
                'lng' => (float) $v->check_in_longitude,
            ];
        }

        return [
            'multi' => true,
            'points' => $points,
            'visit_count' => count($points),
            'sales_count' => count($legend),
            'legend' => array_values($legend),
        ];
    }

    /** Jarak garis lurus antar titik berurutan (meter). Browser mengganti dengan jarak jalan bila OSRM tersedia. */
    public function totalDistance(array $points): float
    {
        $total = 0.0;
        for ($i = 1; $i < count($points); $i++) {
            $total += Geo::distance($points[$i - 1]['lat'], $points[$i - 1]['lng'], $points[$i]['lat'], $points[$i]['lng']);
        }
        return $total;
    }
}
