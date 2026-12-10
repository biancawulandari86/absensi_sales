<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\FuelClaim;
use App\Models\Setting;
use App\Models\Vehicle;
use App\Models\Visit;
use App\Support\Geo;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Audit BBM: km resmi = selisih odometer antar klaim disetujui (satu kendaraan). Km GPS kerja = pembanding.
 * Liter wajar = km odometer / km-per-liter kendaraan, dibanding liter di nota.
 *
 * ASUMSI: tiap klaim = isi penuh (full tank) kecuali dicentang lain. Km GPS dihitung untuk hari (klaim sebelumnya, klaim ini],
 * milik pemakai kendaraan. Km GPS = batas bawah (hanya titik kerja + kunjungan), bukan seluruh pemakaian.
 */
class FuelAuditService
{
    /** Batas rentang hari agar hitung GPS tidak berat (OSRM). */
    public const MAX_DAYS = 62;

    public function __construct(protected DailyRouteReport $routeReport) {}

    public static function tolerancePct(): float
    {
        $v = (float) Setting::get('fuel_tolerance_pct', 20);

        return $v >= 0 ? $v : 20.0;
    }

    /** Klaim disetujui terakhir untuk kendaraan ini dengan odometer lebih kecil dari klaim $claim (pembanding). */
    public function baselineFor(FuelClaim $claim): ?FuelClaim
    {
        return FuelClaim::where('vehicle_id', $claim->vehicle_id)
            ->where('status', 'approved')
            ->where('id', '!=', $claim->id)
            ->where('odometer_km', '<', $claim->odometer_km)
            ->orderByDesc('odometer_km')
            ->first();
    }

    /** Analisis satu klaim terhadap klaim disetujui sebelumnya. */
    public function analyzeClaim(FuelClaim $claim): array
    {
        $claim->loadMissing('vehicle');

        return $this->segment($claim->vehicle, $claim->user_id, $this->baselineFor($claim), collect([$claim]));
    }

    /**
     * Rekap satu kendaraan untuk periode: klaim DISETUJUI dalam [from, to], pembanding = klaim disetujui terakhir sebelum $from.
     * Tanpa pembanding, klaim pertama jadi titik awal (liternya tidak dihitung).
     */
    public function analyzeVehiclePeriod(Vehicle $vehicle, Carbon $from, Carbon $to): ?array
    {
        $claims = FuelClaim::where('vehicle_id', $vehicle->id)
            ->where('status', 'approved')
            ->whereDate('claim_date', '>=', $from->toDateString())
            ->whereDate('claim_date', '<=', $to->toDateString())
            ->orderBy('odometer_km')
            ->get();

        if ($claims->isEmpty()) {
            return null;
        }

        $baseline = FuelClaim::where('vehicle_id', $vehicle->id)
            ->where('status', 'approved')
            ->whereDate('claim_date', '<', $from->toDateString())
            ->orderByDesc('odometer_km')
            ->first();

        $userId = $claims->last()->user_id;

        return $this->segment($vehicle, $userId, $baseline, $claims);
    }

    /**
     * @param  Collection<int,FuelClaim>  $claims  urut odometer naik
     */
    protected function segment(Vehicle $vehicle, int $userId, ?FuelClaim $baseline, Collection $claims): array
    {
        $tol = self::tolerancePct();
        $kmpl = (float) $vehicle->km_per_liter;

        // Klaim pertama tanpa pembanding hanya jadi titik awal odometer
        $start = $baseline ?: $claims->first();
        $counted = $baseline ? $claims : $claims->slice(1);
        $last = $claims->last();

        $total = (float) $claims->sum('total_amount');
        $out = [
            'vehicle' => $vehicle,
            'user_id' => $userId,
            'claims' => $claims->count(),
            'baseline' => $baseline,
            'from' => $start?->claim_date,
            'to' => $last->claim_date,
            'total_amount' => $total,
            'liters_all' => (float) $claims->sum('liters'),
            'odo_km' => null,
            'liters_bought' => null,
            'liters_expected' => null,
            'liters_diff_pct' => null,
            'gps_km' => null,
            'gps_estimated' => false,
            'gps_note' => null,
            'flags' => [],
            'tolerance' => $tol,
        ];

        if ($counted->isEmpty() || $last->odometer_km <= $start->odometer_km) {
            $out['flags'][] = ['level' => 'info', 'text' => 'Belum ada pembanding. Klaim pertama jadi titik awal odometer.'];

            return $out;
        }

        $odo = $last->odometer_km - $start->odometer_km;
        $out['odo_km'] = $odo;
        $out['liters_bought'] = (float) $counted->sum('liters');
        $out['liters_expected'] = $kmpl > 0 ? round($odo / $kmpl, 2) : null;

        // Isi tidak penuh: perbandingan liter tidak valid
        $partial = $claims->contains(fn ($c) => !$c->full_tank) || ($baseline && !$baseline->full_tank);
        if ($partial) {
            $out['flags'][] = ['level' => 'info', 'text' => 'Ada klaim tidak isi penuh, perbandingan liter hanya perkiraan kasar.'];
        }

        if ($out['liters_expected'] > 0) {
            $out['liters_diff_pct'] = round(($out['liters_bought'] - $out['liters_expected']) / $out['liters_expected'] * 100, 1);
            if (!$partial && $out['liters_diff_pct'] > $tol) {
                $out['flags'][] = ['level' => 'red', 'text' => "Liter di nota {$out['liters_diff_pct']}% lebih banyak dari kebutuhan menurut odometer (batas {$tol}%)."];
            } elseif (!$partial && $out['liters_diff_pct'] < -$tol) {
                $abs = abs($out['liters_diff_pct']);
                $out['flags'][] = ['level' => 'amber', 'text' => "Liter di nota {$abs}% lebih sedikit dari kebutuhan menurut odometer. Cek apakah ada nota yang belum diklaim."];
            }
        }

        // GPS kerja sebagai pembanding odometer
        $gpsFrom = $start->claim_date->copy()->addDay();
        $gpsTo = $last->claim_date->copy();
        if ($gpsFrom->gt($gpsTo)) {
            $out['gps_note'] = 'Klaim di tanggal yang sama, km GPS tidak bisa dihitung.';
        } elseif ($gpsFrom->diffInDays($gpsTo) + 1 > self::MAX_DAYS) {
            $out['gps_note'] = 'Rentang lebih dari ' . self::MAX_DAYS . ' hari, km GPS tidak dihitung.';
        } else {
            [$gps, $est] = $this->gpsKm($userId, $gpsFrom, $gpsTo);
            $out['gps_km'] = $gps;
            $out['gps_estimated'] = $est;

            if ($gps <= 0) {
                $out['flags'][] = ['level' => 'amber', 'text' => 'Tidak ada data GPS kerja (mulai kerja/kunjungan) di rentang ini, odometer tidak bisa dibandingkan.'];
            } else {
                if ($odo < $gps * (1 - $tol / 100)) {
                    $out['flags'][] = ['level' => 'red', 'text' => "Odometer ({$odo} km) lebih kecil dari km GPS kerja ({$gps} km). Angka odometer tidak masuk akal."];
                } elseif ($odo > $gps * (1 + $tol / 100)) {
                    $extra = round($odo - $gps, 1);
                    $out['flags'][] = ['level' => 'amber', 'text' => "Odometer {$extra} km lebih besar dari km GPS kerja. Kemungkinan ada pemakaian di luar kerja."];
                }
            }
        }

        return $out;
    }

    /**
     * Total km GPS kerja user di rentang [from, to] (inklusif). Hari lampau di-cache 30 hari.
     * @return array{0:float,1:bool} [km, ada hari yang estimasi (OSRM gagal)]
     */
    public function gpsKm(int $userId, Carbon $from, Carbon $to): array
    {
        $km = 0.0;
        $estimated = false;
        $today = Carbon::today();

        for ($d = $from->copy(); $d->lte($to); $d->addDay()) {
            $date = $d->toDateString();
            if (!$this->dayHasData($userId, $date)) {
                continue;
            }

            $compute = function () use ($userId, $date) {
                $t = $this->routeReport->build($userId, $date)['totals'];

                return ['m' => (int) $t['distance_m'], 'est' => (bool) $t['estimated']];
            };

            try {
                $r = $d->lt($today) ? Cache::remember("fuel_gps_{$userId}_{$date}", now()->addDays(30), $compute) : $compute();
            } catch (\Throwable $e) {
                $r = $compute();
            }

            $km += $r['m'] / 1000;
            $estimated = $estimated || $r['est'];
        }

        return [round($km, 1), $estimated];
    }

    protected function dayHasData(int $userId, string $date): bool
    {
        return Attendance::where('user_id', $userId)->whereDate('date', $date)->exists()
            || Visit::where('user_id', $userId)->whereDate('visit_date', $date)->exists();
    }
}
