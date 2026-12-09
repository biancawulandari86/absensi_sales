<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Alamat tambahan customer (cabang, gudang, toko ke-2, dst). Alamat utama tetap di tabel customers. */
class CustomerAddress extends Model
{
    protected $fillable = [
        'customer_id', 'label', 'address',
        'province_code', 'province', 'regency_code', 'regency', 'district_code', 'district',
        'latitude', 'longitude', 'notes', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Alamat jalan + kecamatan, kab/kota, provinsi (bagian kosong dilewati). */
    public function getFullAddressAttribute(): string
    {
        return collect([$this->address, $this->district, $this->regency, $this->province])
            ->filter(fn ($v) => filled($v))->implode(', ');
    }
}
