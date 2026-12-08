<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Leave extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'days',
        'type',
        'reason',
        'attachment',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    /** Jenis izin. Nilai DB (enum lama) dipertahankan, hanya label yang diganti. */
    public const TYPES = [
        'sick' => 'Sakit',
        'unpaid' => 'Izin',
        'annual' => 'Cuti',
        'other' => 'Lainnya',
    ];

    /** Jenis untuk menu Izin. Cuti ('annual') punya menu sendiri + jenis cuti di tabel leave_types. */
    public const IZIN_TYPES = ['sick' => 'Sakit', 'unpaid' => 'Izin', 'other' => 'Lainnya'];

    public function isCuti(): bool
    {
        return $this->type === 'annual';
    }

    public function leaveType()
    {
        return $this->belongsTo(LeaveType::class);
    }

    /** Tidak dipotong gaji: cuti, atau sakit yang melampirkan surat dokter. */
    public function isPaid(): bool
    {
        return $this->type === 'annual' || ($this->type === 'sick' && filled($this->attachment));
    }

    public function typeLabel(): string
    {
        if ($this->isCuti() && $this->leaveType) {
            return $this->leaveType->name;
        }

        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    /** Izin approved per user per tanggal: [user_id]['Y-m-d'] => Leave. $userIds null = semua. */
    public static function approvedMap($userIds, $start, $end): array
    {
        $start = \Carbon\Carbon::parse($start)->startOfDay();
        $end = \Carbon\Carbon::parse($end)->startOfDay();
        $map = [];

        $leaves = self::with('user', 'leaveType')->where('status', 'approved')
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->get();

        foreach ($leaves as $leave) {
            $day = $leave->start_date->copy()->max($start)->copy();
            $last = $leave->end_date->copy()->min($end)->copy();
            for (; $day->lte($last); $day->addDay()) {
                $key = $day->toDateString();
                if (! isset($map[$leave->user_id][$key]) || $leave->isPaid()) {
                    $map[$leave->user_id][$key] = $leave;
                }
            }
        }

        return $map;
    }

    /** Rekap satu user: gabung baris absensi + hari izin, terbaru dulu. */
    public static function recap($attendances, int $userId, $start, $end): \Illuminate\Support\Collection
    {
        $izin = self::approvedMap([$userId], $start, $end)[$userId] ?? [];
        $hadir = $attendances->keyBy(fn ($a) => $a->date->toDateString());

        return collect(array_keys($izin))->merge($hadir->keys())->unique()->sortDesc()->values()
            ->map(fn ($d) => (object) [
                'date' => \Carbon\Carbon::parse($d),
                'attendance' => $hadir->get($d),
                'leave' => $izin[$d] ?? null,
            ]);
    }

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function getAttachmentUrl(): ?string
    {
        return $this->attachment ? Storage::disk('supabase')->url($this->attachment) : null;
    }
}
