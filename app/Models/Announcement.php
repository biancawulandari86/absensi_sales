<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Announcement extends Model
{
    protected $fillable = ['title', 'body', 'file_path', 'file_name', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean'];

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('supabase')->url($this->file_path) : null;
    }
}
