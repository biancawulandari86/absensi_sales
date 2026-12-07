<?php

namespace App\Services;

use App\Support\Geo;

/**
 * Absensi sales: tidak ada lokasi kantor / radius kantor.
 * Yang divalidasi hanya koordinat masuk akal. Radius dipakai per-customer (lihat VisitService).
 */
class GpsValidationService
{
    /** Akurasi terburuk (meter) yang masih diterima. Lebih buruk dari ini = tolak, minta ulang. */
    public const MAX_ACCURACY = 150;

    public function validateCoordinates(float $latitude, float $longitude, ?float $accuracy = null): array
    {
        if (!Geo::validCoordinates($latitude, $longitude)) {
            return ['valid' => false, 'message' => 'Koordinat GPS tidak valid. Aktifkan GPS lalu ambil lokasi lagi.'];
        }

        if ($accuracy !== null && $accuracy > self::MAX_ACCURACY) {
            return [
                'valid' => false,
                'message' => 'Akurasi GPS terlalu rendah (+/-' . round($accuracy) . ' m). Pindah ke area terbuka lalu ambil lokasi lagi.',
            ];
        }

        return ['valid' => true, 'message' => 'Location valid'];
    }
}
