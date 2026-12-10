<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AuditLog;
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
            return ['success' => false, 'message' => 'Anda sudah mulai kerja hari ini'];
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
        [$photoPath, $photoHash] = $this->storeStampedPhoto($user, $data, 'check_in', 'MULAI KERJA', $now);

        $faceScore = null;
        if ($this->faceService->isEnabled()) {
            $faceResult = $this->faceService->verify($photoPath, $user->id);
            if (!$faceResult['verified']) {
                return ['success' => false, 'message' => 'Verifikasi wajah gagal', 'score' => $faceResult['score']];
            }
            $faceScore = $faceResult['score'];
        }

        // Jam kerja sales fleksibel: tidak ada hitungan telat.
        $lateDuration = 0;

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
            'message' => 'Mulai kerja berhasil',
            'attendance' => $attendance,
            'late_duration' => $lateDuration,
        ];
    }

    /**
     * Check-out harian sales (selesai kerja). Kunjungan yang masih berjalan ditutup otomatis (close_type 'auto').
     */
    public function checkOut(User $user, array $data): array
    {
        $attendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today())
            ->first();

        if (!$attendance || !$attendance->check_in) {
            return ['success' => false, 'message' => 'Anda belum mulai kerja hari ini'];
        }

        if ($attendance->check_out) {
            return ['success' => false, 'message' => 'Anda sudah selesai kerja hari ini'];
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
        [$photoPath, $photoHash] = $this->storeStampedPhoto($user, $data, 'check_out', 'SELESAI KERJA', $now);

        $faceScore = null;
        if ($this->faceService->isEnabled()) {
            $faceScore = $this->faceService->verify($photoPath, $user->id)['score'];
        }

        // Jam kerja sales fleksibel: tidak ada hitungan pulang cepat.
        $workDuration = $this->calculateWorkDuration($attendance->check_in, $now);
        $earlyLeaveDuration = 0;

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

        $autoClosed = app(VisitService::class)->autoCloseOngoing($user);

        return [
            'success' => true,
            'message' => 'Selesai kerja berhasil' . ($autoClosed ? " ({$autoClosed} kunjungan berjalan ditutup otomatis)" : ''),
            'attendance' => $attendance,
            'work_duration' => $workDuration,
        ];
    }

    /**
     * Lupa selesai kerja (hari sebelumnya): isi jam pulang + alasan, tanpa foto/GPS.
     * Hanya untuk tanggal yang sudah lewat; ditandai close_type=manual supaya admin bisa meninjau.
     */
    public function forceCheckOut(User $user, Attendance $attendance, array $data): array
    {
        if ($attendance->user_id !== $user->id) {
            return ['success' => false, 'message' => 'Absensi ini bukan milik Anda.'];
        }
        if (!$attendance->check_in) {
            return ['success' => false, 'message' => 'Absensi ini belum mulai kerja.'];
        }
        if ($attendance->check_out) {
            return ['success' => false, 'message' => 'Absensi ini sudah selesai kerja.'];
        }
        if (!$attendance->date->lt(Carbon::today())) {
            return ['success' => false, 'message' => 'Absensi hari ini: pakai Selesai Kerja biasa (foto + lokasi).'];
        }

        if ($attendance->date->lt(Carbon::today()->subDays(Attendance::FORGOT_CHECKOUT_DAYS))) {
            return ['success' => false, 'message' => 'Lewat ' . Attendance::FORGOT_CHECKOUT_DAYS . ' hari, tidak bisa diisi sendiri. Hubungi admin.'];
        }

        $date = $attendance->date->toDateString();
        $start = Carbon::parse($date . ' ' . $attendance->getRawOriginal('check_in'));
        $end = Carbon::createFromFormat('Y-m-d\TH:i', $data['end_at']);
        if ($end->lt($start)) {
            return ['success' => false, 'message' => 'Waktu pulang (' . $end->translatedFormat('d M H:i') . ') tidak boleh lebih awal dari mulai kerja (' . $start->translatedFormat('d M H:i') . ').'];
        }
        if ($end->gt(Carbon::now())) {
            return ['success' => false, 'message' => 'Waktu pulang tidak boleh di masa depan.'];
        }
        if ($end->gt($start->copy()->addHours(24))) {
            return ['success' => false, 'message' => 'Durasi kerja maksimal 24 jam dari mulai kerja. Hubungi admin.'];
        }

        $old = $attendance->toArray();
        $attendance->update([
            'check_out' => $end->format('H:i:s'),
            'work_duration' => (int) $end->diffInMinutes($start, true),
            'early_leave_duration' => 0,
            'close_type' => 'manual',
            'close_reason' => $data['reason'],
        ]);

        AuditLog::log('attendance_force_check_out', 'Attendance', $attendance->id, $old, $attendance->toArray());

        // Kunjungan yang masih berjalan sampai tanggal itu ikut ditutup otomatis
        app(VisitService::class)->autoCloseOngoing($user, $date);

        return ['success' => true, 'message' => 'Selesai kerja ' . $attendance->date->translatedFormat('d M Y') . ' dicatat (lupa selesai kerja).', 'attendance' => $attendance];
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

    protected function calculateWorkDuration(string $checkIn, Carbon $checkOut): int
    {
        $start = Carbon::parse($checkIn);
        return (int) $checkOut->diffInMinutes($start, true);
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
