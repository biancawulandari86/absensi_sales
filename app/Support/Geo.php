<?php

namespace App\Support;

class Geo
{
    /** Jarak Haversine antar dua koordinat, dalam meter. */
    public static function distance(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $r = 6371000;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $r * asin(min(1, sqrt($a)));
    }

    public static function validCoordinates(float $lat, float $lng): bool
    {
        return $lat >= -90 && $lat <= 90 && $lng >= -180 && $lng <= 180
            && !($lat == 0.0 && $lng == 0.0);
    }

    /** Format jarak untuk tampilan: "850 m" atau "12.4 km". */
    public static function format(?float $meters): string
    {
        if ($meters === null) {
            return '-';
        }

        return $meters < 1000
            ? round($meters) . ' m'
            : number_format($meters / 1000, 1) . ' km';
    }
}
