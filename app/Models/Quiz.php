<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Quiz extends Model
{
    protected $fillable = ['title', 'questions', 'starts_on', 'ends_on'];
    protected $casts = ['questions' => 'array', 'starts_on' => 'date', 'ends_on' => 'date'];

    public function status(): string
    {
        $today = today()->toDateString();
        if ($this->starts_on && $today < $this->starts_on->toDateString()) return 'Belum dibuka';
        return $this->ends_on && $today > $this->ends_on->toDateString() ? 'Ditutup' : 'Dibuka';
    }

    public function period(): string
    {
        return $this->starts_on ? $this->starts_on->translatedFormat('d M Y') . ' - ' . $this->ends_on->translatedFormat('d M Y') : 'Tanpa batas';
    }
    public function users()
    {
        return $this->belongsToMany(User::class)->withPivot('score', 'answers')->withTimestamps();
    }
}
