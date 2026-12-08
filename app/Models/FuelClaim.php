<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Klaim pembelian BBM (foto nota + odometer). Audit saja, tidak masuk payroll. */
class FuelClaim extends Model
{
    public const STATUSES = ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    protected $fillable = [
        'user_id', 'vehicle_id', 'claim_date', 'fuel_type', 'liters', 'price_per_liter', 'total_amount',
        'odometer_km', 'full_tank', 'receipt_photo', 'notes',
        'status', 'reviewed_by', 'reviewed_at', 'review_note',
    ];

    protected $casts = [
        'claim_date' => 'date',
        'liters' => 'float',
        'price_per_liter' => 'float',
        'total_amount' => 'float',
        'odometer_km' => 'integer',
        'full_tank' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getFuelLabelAttribute(): string
    {
        return Vehicle::FUEL_TYPES[$this->fuel_type] ?? ucfirst((string) $this->fuel_type);
    }

    public function getReceiptUrlAttribute(): ?string
    {
        return $this->receipt_photo ? Storage::disk('supabase')->url($this->receipt_photo) : null;
    }

    /** Kelas badge status (glass). */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'approved' => 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30',
            'rejected' => 'bg-red-400/20 text-red-700 dark:text-red-300 border-red-400/30',
            default => 'bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30',
        };
    }
}
