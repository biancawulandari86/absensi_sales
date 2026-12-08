<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeaveType extends Model
{
    protected $fillable = ['name', 'quota_days', 'requires_attachment', 'is_active'];

    protected $casts = [
        'quota_days' => 'integer',
        'requires_attachment' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function quotaLabel(): string
    {
        return $this->quota_days === null ? 'Tanpa batas' : $this->quota_days . ' hari / tahun';
    }
}
