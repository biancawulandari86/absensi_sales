<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];

    /**
     * Get all users with this role
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Check if this is admin role
     */
    public function isAdmin(): bool
    {
        return $this->name === 'admin';
    }

    /**
     * Check if this is koordinator role
     */
    /** Nama peran untuk tampilan. Nilai di database tetap karyawan/atasan. */
    public function label(): string
    {
        return ['karyawan' => 'Sales', 'atasan' => 'Koordinator', 'admin' => 'Admin'][$this->name] ?? ucfirst($this->name);
    }

    public function isAtasan(): bool
    {
        return $this->name === 'atasan';
    }

    /**
     * Check if this is sales role
     */
    public function isKaryawan(): bool
    {
        return $this->name === 'karyawan';
    }
}
