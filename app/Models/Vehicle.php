<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Kendaraan fasilitas kantor. Satu kendaraan dipasang ke satu sales/atasan. */
class Vehicle extends Model
{
    public const FUEL_TYPES = [
        'pertalite' => 'Pertalite',
        'pertamax' => 'Pertamax',
        'pertamax_turbo' => 'Pertamax Turbo',
        'solar' => 'Solar',
        'dexlite' => 'Dexlite',
    ];

    protected $fillable = ['plate', 'name', 'fuel_type', 'km_per_liter', 'user_id', 'is_active', 'notes'];

    protected $casts = [
        'km_per_liter' => 'float',
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function claims(): HasMany
    {
        return $this->hasMany(FuelClaim::class);
    }

    public function getFuelLabelAttribute(): string
    {
        return self::FUEL_TYPES[$this->fuel_type] ?? ucfirst((string) $this->fuel_type);
    }

    /** "B 1234 XY - Avanza" */
    public function getLabelAttribute(): string
    {
        return $this->plate . ' - ' . $this->name;
    }
}
