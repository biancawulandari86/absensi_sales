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
