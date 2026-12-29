<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'user_id', 'name', 'company', 'pic_name', 'phone', 'address',
        'province_code', 'province', 'regency_code', 'regency', 'district_code', 'district',
        'latitude', 'longitude', 'notes', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    /** Alamat jalan + kecamatan, kab/kota, provinsi (bagian kosong dilewati). */
    public function getFullAddressAttribute(): string
    {
        return collect([$this->address, $this->district, $this->regency, $this->province])
            ->filter(fn ($v) => filled($v))->implode(', ');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    /** Alamat tambahan (alamat utama = kolom customers sendiri). */
    public function addresses(): HasMany
    {
        return $this->hasMany(CustomerAddress::class)->orderBy('id');
    }

    /**
     * Semua titik yang bisa dikunjungi: alamat utama (id null) + alamat tambahan AKTIF.
     * Bentuk seragam [id, label, address, lat, lng] dipakai form kunjungan, radius, dan peta.
     */
    public function visitPlaces(): array
    {
        $places = [[
            'id' => null,
            'label' => 'Alamat utama',
            'address' => $this->full_address,
            'lat' => $this->latitude,
            'lng' => $this->longitude,
        ]];

        foreach ($this->addresses as $a) {
            if (!$a->is_active) {
                continue;
            }
            $places[] = [
                'id' => $a->id,
                'label' => $a->label,
                'address' => $a->full_address,
                'lat' => $a->latitude,
                'lng' => $a->longitude,
            ];
        }

        return $places;
    }

    /** Titik untuk satu alamat (null = utama). Null bila alamat tambahan bukan milik customer ini / nonaktif. */
    public function placeFor(?int $addressId): ?array
    {
        foreach ($this->visitPlaces() as $p) {
            if ($p['id'] === $addressId) {
                return $p;
            }
        }

        return null;
    }

    /** Ada minimal satu titik berkoordinat (alamat utama atau tambahan aktif). */
    public function hasAnyCoordinates(): bool
    {
        return collect($this->visitPlaces())->contains(fn ($p) => $p['lat'] !== null && $p['lng'] !== null);
    }

    /** Customer yang boleh dikunjungi sales: milik sendiri atau tanpa pemilik (pool bersama). */
    public function scopeForSales($query, int $userId)
    {
        return $query->where(function ($q) use ($userId) {
            $q->where('user_id', $userId)->orWhereNull('user_id');
        });
    }

    /**
     * Customer yang boleh DIKUNJUNGI user.
     * Sales: milik sendiri + pool. Koordinator: HANYA milik sales bawahannya (supervisor_id = atasan); pool, customer koordinator lain,
     * dan customer sales tanpa supervisor tidak termasuk.
     */
    public function scopeVisitableBy($query, User $user)
    {
        if ($user->isAtasan()) {
            return $query->whereIn('user_id', User::where('supervisor_id', $user->id)->select('id'));
        }

        return $query->forSales($user->id);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /** Label tampil: "Nama (Perusahaan)". */
    public function getLabelAttribute(): string
    {
        return $this->company ? "{$this->name} ({$this->company})" : $this->name;
    }
}
