<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    protected $fillable = [
        'user_id',
        'date',
        'check_in',
        'check_in_latitude',
        'check_in_longitude',
        'check_in_photo',
        'check_in_face_score',
        'check_in_address',
        'check_out',
        'check_out_latitude',
        'check_out_longitude',
        'check_out_photo',
        'check_out_face_score',
        'check_out_address',
        'status',
        'notes',
        'work_duration',
        'late_duration',
        'early_leave_duration',
        'check_in_accuracy',
        'check_out_accuracy',
        'check_in_photo_hash',
        'check_out_photo_hash',
        'close_type',
        'close_reason',
    ];

    protected $casts = [
        'date' => 'date',
        'check_in' => 'datetime:H:i',
        'check_out' => 'datetime:H:i',
    ];

    /** Batas hari mundur untuk isi check-out manual (lupa check-out). */
    public const FORGOT_CHECKOUT_DAYS = 7;

    /** Absensi hari sebelumnya (maks FORGOT_CHECKOUT_DAYS hari ke belakang) yang sudah check-in tapi belum check-out. */
    public static function forgottenFor(int $userId, int $limit = 5)
    {
        return static::where('user_id', $userId)
            ->whereNotNull('check_in')
            ->whereNull('check_out')
            ->whereDate('date', '<', \Carbon\Carbon::today())
            ->whereDate('date', '>=', \Carbon\Carbon::today()->subDays(self::FORGOT_CHECKOUT_DAYS))
            ->orderByDesc('date')
            ->limit($limit)
            ->get();
    }

    /**
     * Total menit kerja per user (check-in s/d check-out kerja). Tanggal null = tanpa batas.
     * Hari tanpa check-out tidak punya work_duration, jadi tidak dihitung.
     */
    public static function workMinutesPerUser(array $userIds, ?string $from = null, ?string $to = null)
    {
        return static::query()
            ->whereIn('user_id', $userIds)
            ->when($from, fn ($q) => $q->whereDate('date', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('date', '<=', $to))
            ->selectRaw('user_id, coalesce(sum(work_duration), 0) as minutes')
            ->groupBy('user_id')
            ->pluck('minutes', 'user_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function visits(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function isValid(): bool
    {
        return $this->status === 'valid';
    }

    public function isLate(): bool
    {
        return $this->late_duration > 0;
    }

    public function hasEarlyLeave(): bool
    {
        return $this->early_leave_duration > 0;
    }
}
