<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $fillable = [
        'user_id', 'name', 'company', 'pic_name', 'phone', 'address',
        'latitude', 'longitude', 'notes', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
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
     * Sales: milik sendiri + pool. Atasan: HANYA milik sales bawahannya (supervisor_id = atasan); pool, customer atasan lain,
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
