<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Visit extends Model
{
    public const PURPOSES = [
        'visit' => 'Kunjungan rutin',
        'offer' => 'Penawaran',
        'follow_up' => 'Follow up',
        'closing' => 'Closing / deal',
        'delivery' => 'Pengiriman / instalasi',
        'collection' => 'Penagihan',
        'other' => 'Lainnya',
    ];

    protected $fillable = [
        'user_id', 'customer_id', 'customer_address_id', 'attendance_id', 'visit_date', 'purpose', 'status', 'close_type', 'close_reason',
        'check_in_at', 'check_in_latitude', 'check_in_longitude', 'check_in_accuracy',
        'check_in_address', 'check_in_photo', 'check_in_photo_hash', 'check_in_distance',
        'check_out_at', 'check_out_latitude', 'check_out_longitude', 'check_out_accuracy',
        'check_out_address', 'check_out_photo', 'check_out_photo_hash', 'check_out_distance',
        'duration_minutes', 'is_off_location', 'notes',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'is_off_location' => 'boolean',
        'check_in_latitude' => 'float',
        'check_in_longitude' => 'float',
        'check_out_latitude' => 'float',
        'check_out_longitude' => 'float',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** Alamat tambahan yang dikunjungi. NULL = alamat utama customer. */
    public function customerAddress(): BelongsTo
    {
        return $this->belongsTo(CustomerAddress::class);
    }

    /** Titik yang dikunjungi: [id, label, address, lat, lng]. Alamat utama bila customer_address_id kosong. */
    public function place(): array
    {
        $c = $this->customer;
        if ($this->customer_address_id && ($a = $this->customerAddress)) {
            return [
                'id' => $a->id, 'label' => $a->label, 'address' => $a->full_address,
                'lat' => $a->latitude, 'lng' => $a->longitude,
            ];
        }

        return [
            'id' => null, 'label' => 'Alamat utama', 'address' => $c?->full_address,
            'lat' => $c?->latitude, 'lng' => $c?->longitude,
        ];
    }

    /** "Nama (Perusahaan)" + " - Label alamat" bila yang dikunjungi alamat tambahan. */
    public function getPlaceLabelAttribute(): string
    {
        $base = $this->customer?->label ?? 'Customer';
        if ($this->customer_address_id && $this->customerAddress) {
            return $base . ' - ' . $this->customerAddress->label;
        }

        return $base;
    }

    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * Rekap kunjungan per sales dari query yang sudah difilter.
     * Hasil: Collection keyed user_id => {total, done, ongoing, off_location, customers, minutes}.
     */
    public static function summaryPerUser($query)
    {
        return (clone $query)
            ->setEagerLoads([])
            ->reorder()
            ->selectRaw(
                'user_id, count(*) as total, '
                . "count(*) filter (where status = 'done') as done, "
                . "count(*) filter (where status = 'ongoing') as ongoing, "
                . 'count(*) filter (where is_off_location) as off_location, '
                . 'count(*) filter (where close_type is not null) as forgot_checkout, '
                . 'count(distinct customer_id) as customers, '
                . 'coalesce(sum(duration_minutes), 0) as minutes'
            )
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');
    }

    /** Ditutup tanpa check-out normal (tutup manual atau otomatis). */
    public function wasForceClosed(): bool
    {
        return $this->close_type !== null;
    }

    public function getCloseLabelAttribute(): ?string
    {
        return match ($this->close_type) {
            'manual' => 'Lupa check-out',
            'auto' => 'Ditutup otomatis',
            default => null,
        };
    }

    public function isOngoing(): bool
    {
        return $this->status === 'ongoing';
    }

    public function getPurposeLabelAttribute(): string
    {
        return self::PURPOSES[$this->purpose] ?? ucfirst((string) $this->purpose);
    }

    public function getCheckInPhotoUrlAttribute(): ?string
    {
        return $this->check_in_photo ? Storage::disk('supabase')->url($this->check_in_photo) : null;
    }

    public function getCheckOutPhotoUrlAttribute(): ?string
    {
        return $this->check_out_photo ? Storage::disk('supabase')->url($this->check_out_photo) : null;
    }
}
