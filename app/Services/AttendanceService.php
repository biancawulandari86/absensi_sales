<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AttendanceService
{
    public function __construct(
        protected GpsValidationService $gpsService,
        protected FaceRecognitionService $faceService,
        protected PhotoStampService $stampService
    ) {}

    /**
     * Check-in harian sales (mulai kerja). Tidak ada validasi lokasi kantor.
     * Foto dicap timestamp + GPS di server.
     */
    public function checkIn(User $user, array $data): array
    {
        $existing = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today())
            ->first();

        if ($existing && $existing->check_in) {
            return ['success' => false, 'message' => 'You have already checked in today'];
        }

        $gps = $this->gpsService->validateCoordinates(
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['accuracy']) ? (float) $data['accuracy'] : null
        );
        if (!$gps['valid']) {
            return ['success' => false, 'message' => $gps['message']];
        }

        $now = Carbon::now();
        [$photoPath, $photoHash] = $this->storeStampedPhoto($user, $data, 'check_in', 'CHECK-IN', $now);

        $faceScore = null;
        if ($this->faceService->isEnabled()) {
            $faceResult = $this->faceService->verify($photoPath, $user->id);
            if (!$faceResult['verified']) {
                return ['success' => false, 'message' => 'Face verification failed', 'score' => $faceResult['score']];
            }
            $faceScore = $faceResult['score'];
        }

        $workStartTime = Setting::get('work_start_time', '08:00');
        $lateDuration = $this->calculateLateDuration($now, $workStartTime);

        $attendance = Attendance::updateOrCreate(
            ['user_id' => $user->id, 'date' => Carbon::today()],
            [
                'check_in' => $now->format('H:i:s'),
                'check_in_latitude' => $data['latitude'],
                'check_in_longitude' => $data['longitude'],
                'check_in_accuracy' => $data['accuracy'] ?? null,
                'check_in_photo' => $photoPath,
                'check_in_photo_hash' => $photoHash,
                'check_in_face_score' => $faceScore,
                'check_in_address' => isset($data['address']) ? mb_substr((string) $data['address'], 0, 255) : null,
                'late_duration' => $lateDuration,
                'status' => 'valid',
            ]
        );

        AuditLog::log('check_in', 'Attendance', $attendance->id, null, $attendance->toArray());

        return [
            'success' => true,
            'message' => 'Check-in successful',
            'attendance' => $attendance,
            'late_duration' => $lateDuration,
        ];
    }

    /**
     * Check-out harian sales (selesai kerja). Ditolak bila masih ada kunjungan berjalan.
     */
    public function checkOut(User $user, array $data): array
    {
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today())
            ->first();

        if (!$attendance || !$attendance->check_in) {
            return ['success' => false, 'message' => 'You have not checked in today'];
        }

        if ($attendance->check_out) {
            return ['success' => false, 'message' => 'You have already checked out today'];
        }

        $ongoing = Visit::where('user_id', $user->id)->where('status', 'ongoing')->exists();
        if ($ongoing) {
            return ['success' => false, 'message' => 'Masih ada kunjungan berjalan. Check-out kunjungan dulu sebelum pulang.'];
        }

        $gps = $this->gpsService->validateCoordinates(
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['accuracy']) ? (float) $data['accuracy'] : null
        );
        if (!$gps['valid']) {
            return ['success' => false, 'message' => $gps['message']];
        }

        $now = Carbon::now();
        [$photoPath, $photoHash] = $this->storeStampedPhoto($user, $data, 'check_out', 'CHECK-OUT', $now);

        $faceScore = null;
        if ($this->faceService->isEnabled()) {
            $faceScore = $this->faceService->verify($photoPath, $user->id)['score'];
        }

        $workEndTime = Setting::get('work_end_time', '17:00');
        $workDuration = $this->calculateWorkDuration($attendance->check_in, $now);
        $earlyLeaveDuration = $this->calculateEarlyLeaveDuration($now, $workEndTime);

        $oldValues = $attendance->toArray();
        $attendance->update([
            'check_out' => $now->format('H:i:s'),
            'check_out_latitude' => $data['latitude'],
            'check_out_longitude' => $data['longitude'],
            'check_out_accuracy' => $data['accuracy'] ?? null,
            'check_out_photo' => $photoPath,
            'check_out_photo_hash' => $photoHash,
            'check_out_face_score' => $faceScore,
            'check_out_address' => isset($data['address']) ? mb_substr((string) $data['address'], 0, 255) : null,
            'work_duration' => $workDuration,
            'early_leave_duration' => $earlyLeaveDuration,
        ]);

        AuditLog::log('check_out', 'Attendance', $attendance->id, $oldValues, $attendance->toArray());

        return [
            'success' => true,
            'message' => 'Check-out successful',
            'attendance' => $attendance,
            'work_duration' => $workDuration,
        ];
    }

    /**
     * Cap foto (server) + simpan ke Supabase. Return [path, sha256].
     * Dipakai juga oleh VisitService.
     */
    public function storeStampedPhoto(User $user, array $data, string $type, string $label, Carbon $at, ?string $extra = null, string $folder = 'attendance'): array
    {
        $lines = $this->stampService->lines(
            $label,
            $user->name,
            (float) $data['latitude'],
            (float) $data['longitude'],
            isset($data['accuracy']) ? (float) $data['accuracy'] : null,
            $data['address'] ?? null,
            $extra,
            $at
        );

        [$binary, $hash] = $this->stampService->process(
            (string) $data['photo_data'],
            $data['photo_stamped'] ?? null,
            $lines
        );

        // Nama file tidak bisa ditebak (random) karena bucket public
        $path = $folder . '/' . $type . '/' . $user->id . '_' . $at->format('Ymd_His') . '_' . Str::lower(Str::random(10)) . '.jpg';
        Storage::disk('supabase')->put($path, $binary);

        return [$path, $hash];
    }

    protected function calculateLateDuration(Carbon $checkIn, string $workStartTime): int
    {
        $startTime = Carbon::createFromFormat('H:i', $workStartTime);
        $tolerance = Setting::get('late_tolerance', 15);

        if ($checkIn->lessThanOrEqualTo($startTime->copy()->addMinutes($tolerance))) {
            return 0;
        }

        return $checkIn->diffInMinutes($startTime, true);
    }

    protected function calculateWorkDuration(string $checkIn, Carbon $checkOut): int
    {
        $start = Carbon::parse($checkIn);
        return $checkOut->diffInMinutes($start, true);
    }

    protected function calculateEarlyLeaveDuration(Carbon $checkOut, string $workEndTime): int
    {
        $endTime = Carbon::createFromFormat('H:i', $workEndTime);

        if ($checkOut->greaterThanOrEqualTo($endTime)) {
            return 0;
        }

        return $endTime->diffInMinutes($checkOut, true);
    }

    public function getUserAttendanceHistory(User $user, ?string $month = null)
    {
        $query = Attendance::where('user_id', $user->id);

        if ($month) {
            $date = Carbon::createFromFormat('Y-m', $month);
            $query->whereYear('date', $date->year)
                  ->whereMonth('date', $date->month);
        }

        return $query->orderBy('date', 'desc')->get();
    }
}
