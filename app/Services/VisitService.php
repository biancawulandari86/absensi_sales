<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Support\Geo;
use Carbon\Carbon;

/**
 * Kunjungan sales ke customer: check-in di lokasi customer, check-out saat selesai.
 * Foto dicap timestamp + GPS di server. Radius customer hanya MENANDAI (off-location), tidak menolak.
 */
class VisitService
{
    public function __construct(
        protected GpsValidationService $gpsService,
        protected AttendanceService $attendanceService
    ) {}

    public function start(User $user, Customer $customer, array $data): array
    {
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today())
            ->first();

        if (!$attendance || !$attendance->check_in) {
            return ['success' => false, 'message' => 'Check-in kerja dulu sebelum mulai kunjungan.'];
        }
        if ($attendance->check_out) {
            return ['success' => false, 'message' => 'Anda sudah check-out kerja hari ini.'];
        }

        if (Visit::where('user_id', $user->id)->where('status', 'ongoing')->exists()) {
            return ['success' => false, 'message' => 'Masih ada kunjungan berjalan. Check-out kunjungan itu dulu.'];
        }

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $accuracy = isset($data['accuracy']) ? (float) $data['accuracy'] : null;

        $gps = $this->gpsService->validateCoordinates($lat, $lng, $accuracy);
        if (!$gps['valid']) {
            return ['success' => false, 'message' => $gps['message']];
        }

        [$distance, $off] = $this->distanceToCustomer($customer, $lat, $lng);

        $now = Carbon::now();
        [$path, $hash] = $this->attendanceService->storeStampedPhoto(
            $user, $data, 'check_in', 'VISIT IN', $now, $customer->label, 'visit'
        );

        $visit = Visit::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'attendance_id' => $attendance->id,
            'visit_date' => $now->toDateString(),
            'purpose' => $data['purpose'] ?? 'visit',
            'status' => 'ongoing',
            'check_in_at' => $now,
            'check_in_latitude' => $lat,
            'check_in_longitude' => $lng,
            'check_in_accuracy' => $accuracy,
            'check_in_address' => $data['address'] ?? null,
            'check_in_photo' => $path,
            'check_in_photo_hash' => $hash,
            'check_in_distance' => $distance,
            'is_off_location' => $off,
        ]);

        AuditLog::log('visit_check_in', 'Visit', $visit->id, null, $visit->toArray());

        return ['success' => true, 'message' => 'Check-in kunjungan berhasil', 'visit' => $visit, 'off_location' => $off];
    }

    public function finish(User $user, Visit $visit, array $data): array
    {
        if ($visit->user_id !== $user->id) {
            return ['success' => false, 'message' => 'Kunjungan ini bukan milik Anda.'];
        }
        if (!$visit->isOngoing()) {
            return ['success' => false, 'message' => 'Kunjungan ini sudah selesai.'];
        }

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $accuracy = isset($data['accuracy']) ? (float) $data['accuracy'] : null;

        $gps = $this->gpsService->validateCoordinates($lat, $lng, $accuracy);
        if (!$gps['valid']) {
            return ['success' => false, 'message' => $gps['message']];
        }

        $visit->loadMissing('customer');
        [$distance, $off] = $this->distanceToCustomer($visit->customer, $lat, $lng);

        $now = Carbon::now();
        [$path, $hash] = $this->attendanceService->storeStampedPhoto(
            $user, $data, 'check_out', 'VISIT OUT', $now, $visit->customer->label, 'visit'
        );

        $old = $visit->toArray();
        $visit->update([
            'status' => 'done',
            'check_out_at' => $now,
            'check_out_latitude' => $lat,
            'check_out_longitude' => $lng,
            'check_out_accuracy' => $accuracy,
            'check_out_address' => $data['address'] ?? null,
            'check_out_photo' => $path,
            'check_out_photo_hash' => $hash,
            'check_out_distance' => $distance,
            'duration_minutes' => (int) $visit->check_in_at->diffInMinutes($now, true),
            'is_off_location' => $visit->is_off_location || $off,
            'notes' => $data['notes'] ?? null,
        ]);

        AuditLog::log('visit_check_out', 'Visit', $visit->id, $old, $visit->toArray());

        return ['success' => true, 'message' => 'Kunjungan selesai', 'visit' => $visit];
    }

    /** @return array{0:?int,1:bool} [jarak meter ke titik customer, di luar radius?] */
    protected function distanceToCustomer(Customer $customer, float $lat, float $lng): array
    {
        if (!$customer->hasCoordinates()) {
            return [null, false];
        }

        $distance = (int) round(Geo::distance($lat, $lng, $customer->latitude, $customer->longitude));
        $radius = (int) Setting::get('visit_radius', 300);

        return [$distance, $radius > 0 && $distance > $radius];
    }
}
