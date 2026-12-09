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
 * Foto dicap timestamp + GPS di server. Check-in DAN check-out wajib di dalam radius (setting visit_radius)
 * dari titik lokasi customer; di luar radius ditolak. Radius 0 = cek dimatikan.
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

        // Atasan hanya boleh mengunjungi customer milik sales bawahannya
        if ($user->isAtasan()) {
            $customer->loadMissing('owner');
            if (!$customer->owner || $customer->owner->supervisor_id !== $user->id) {
                return ['success' => false, 'message' => 'Customer ini bukan milik sales bawahan Anda.'];
            }
        }

        // Alamat yang dikunjungi: kosong = alamat utama; selain itu harus alamat tambahan AKTIF milik customer ini
        $addressId = !empty($data['customer_address_id']) ? (int) $data['customer_address_id'] : null;
        $customer->loadMissing('addresses');
        $place = $customer->placeFor($addressId);
        if (!$place) {
            return ['success' => false, 'message' => 'Alamat customer tidak ditemukan atau sudah nonaktif.'];
        }
        $placeLabel = $this->placeLabel($customer->label, $place);

        $lat = (float) $data['latitude'];
        $lng = (float) $data['longitude'];
        $accuracy = isset($data['accuracy']) ? (float) $data['accuracy'] : null;

        $gps = $this->gpsService->validateCoordinates($lat, $lng, $accuracy);
        if (!$gps['valid']) {
            return ['success' => false, 'message' => $gps['message']];
        }

        [$distance, $off] = $this->distanceToPlace($place, $lat, $lng);
        if ($error = $this->radiusError($placeLabel, $place, $distance, $off, 'check-in')) {
            return ['success' => false, 'message' => $error];
        }

        $now = Carbon::now();
        [$path, $hash] = $this->attendanceService->storeStampedPhoto(
            $user, $data, 'check_in', 'VISIT IN', $now, $placeLabel, 'visit'
        );

        $visit = Visit::create([
            'user_id' => $user->id,
            'customer_id' => $customer->id,
            'customer_address_id' => $addressId,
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

        $visit->loadMissing(['customer', 'customerAddress']);
        $place = $visit->place();
        [$distance, $off] = $this->distanceToPlace($place, $lat, $lng);
        if ($error = $this->radiusError($visit->place_label, $place, $distance, $off, 'check-out')) {
            return ['success' => false, 'message' => $error];
        }

        $now = Carbon::now();
        [$path, $hash] = $this->attendanceService->storeStampedPhoto(
            $user, $data, 'check_out', 'VISIT OUT', $now, $visit->place_label, 'visit'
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

    /**
     * Tutup kunjungan yang lupa di-check-out (sales sudah pindah tempat).
     * Tanpa foto + tanpa cek radius. Jam selesai + alasan wajib. Durasi TIDAK dihitung (duration_minutes null).
     */
    public function forceClose(User $user, Visit $visit, array $data): array
    {
        if ($visit->user_id !== $user->id) {
            return ['success' => false, 'message' => 'Kunjungan ini bukan milik Anda.'];
        }
        if (!$visit->isOngoing()) {
            return ['success' => false, 'message' => 'Kunjungan ini sudah selesai.'];
        }

        $endAt = Carbon::parse($data['end_at']);
        if ($endAt->lt($visit->check_in_at)) {
            return ['success' => false, 'message' => 'Jam selesai tidak boleh lebih awal dari check-in kunjungan.'];
        }
        if ($endAt->gt(Carbon::now())) {
            return ['success' => false, 'message' => 'Jam selesai tidak boleh di masa depan.'];
        }

        $old = $visit->toArray();
        $visit->update([
            'status' => 'done',
            'close_type' => 'manual',
            'close_reason' => $data['reason'],
            'check_out_at' => $endAt,
            'duration_minutes' => null,
            'notes' => $data['notes'] ?? $visit->notes,
        ]);

        AuditLog::log('visit_force_close', 'Visit', $visit->id, $old, $visit->toArray());

        return ['success' => true, 'message' => 'Kunjungan ditutup (lupa check-out).', 'visit' => $visit];
    }

    /** Tutup otomatis semua kunjungan berjalan milik sales (dipanggil saat check-out kerja). Durasi tidak dihitung. */
    public function autoCloseOngoing(User $user, ?string $untilDate = null): int
    {
        $visits = Visit::where('user_id', $user->id)->where('status', 'ongoing')
            ->when($untilDate, fn ($q) => $q->whereDate('visit_date', '<=', $untilDate))
            ->get();

        foreach ($visits as $visit) {
            $old = $visit->toArray();
            $visit->update([
                'status' => 'done',
                'close_type' => 'auto',
                'close_reason' => 'Ditutup otomatis saat check-out kerja',
                'duration_minutes' => null,
            ]);
            AuditLog::log('visit_auto_close', 'Visit', $visit->id, $old, $visit->toArray());
        }

        return $visits->count();
    }

    /** Label tampil + cap foto: "Customer (PT)" + " - Label alamat" bila bukan alamat utama. */
    protected function placeLabel(string $customerLabel, array $place): string
    {
        return $place['id'] === null ? $customerLabel : $customerLabel . ' - ' . $place['label'];
    }

    /** Pesan error bila alamat tanpa titik atau posisi di luar radius; null bila boleh lanjut. */
    protected function radiusError(string $label, array $place, ?int $distance, bool $off, string $aksi): ?string
    {
        $radius = (int) Setting::get('visit_radius', 300);
        if ($radius <= 0) {
            return null;
        }
        if ($place['lat'] === null || $place['lng'] === null) {
            return "Lokasi {$label} belum punya titik lokasi, jadi {$aksi} tidak bisa. Minta admin atau tambahkan titik lewat Edit customer / alamat.";
        }
        if ($off) {
            return "Anda berjarak {$distance} m dari lokasi {$label}. {$aksi} hanya bisa dalam radius {$radius} m.";
        }

        return null;
    }

    /** @return array{0:?int,1:bool} [jarak meter ke titik alamat, di luar radius?] */
    protected function distanceToPlace(array $place, float $lat, float $lng): array
    {
        if ($place['lat'] === null || $place['lng'] === null) {
            return [null, false];
        }

        $distance = (int) round(Geo::distance($lat, $lng, (float) $place['lat'], (float) $place['lng']));
        $radius = (int) Setting::get('visit_radius', 300);

        return [$distance, $radius > 0 && $distance > $radius];
    }
}
