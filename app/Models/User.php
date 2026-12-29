<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role_id',
        'phone',
        'employee_id',
        'base_salary',
        'leave_deduction_per_day',
        'operational_items',
        'operational_daily_rate', 'monthly_bonus', 'bpjs_kesehatan', 'bpjs_ketenagakerjaan', 'pph21',
        'position',
        'supervisor_id',
    ];

    /**
     * Get the role of the user
     */
    public const OPERATIONAL_TYPES = ['daily' => 'Per Hari', 'monthly' => 'Bulanan', 'fixed' => 'Tetap'];

    /** Rincian operasional. Belum pernah disimpan = pakai tarif harian lama. */
    public function operationalItems(): array
    {
        if ($this->operational_items !== null) {
            return json_decode($this->operational_items, true) ?: [];
        }

        return $this->operational_daily_rate > 0
            ? [['name' => 'Operasional harian', 'type' => 'daily', 'amount' => (float) $this->operational_daily_rate]]
            : [];
    }

    /**
     * NIK berikutnya: ikut awalan + jumlah digit NIK user terbaru, nomor = tertinggi berawalan sama + 1.
     * Belum ada NIK berangka = EMP001.
     */
    public static function nextEmployeeId(): string
    {
        $ids = static::whereNotNull('employee_id')->orderByDesc('id')->pluck('employee_id');
        $latest = $ids->first(fn ($v) => preg_match('/\d{1,15}$/', $v));

        if ($latest === null) {
            $prefix = 'EMP';
            $width = 3;
        } else {
            preg_match('/^(.*?)(\d{1,15})$/', $latest, $m);
            [, $prefix, $digits] = $m;
            $width = strlen($digits);
        }

        $pattern = '/^' . preg_quote($prefix, '/') . '(\d{1,15})$/';
        $max = $ids->map(fn ($v) => preg_match($pattern, $v, $x) ? (int) $x[1] : 0)->max() ?? 0;

        return $prefix . str_pad((string) ($max + 1), $width, '0', STR_PAD_LEFT);
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Get the supervisor of the user
     */
    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    /**
     * Get all subordinates of the user
     */
    public function subordinates()
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    /**
     * Get all attendances of the user
     */
    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function customers()
    {
        return $this->hasMany(Customer::class);
    }

    public function visits()
    {
        return $this->hasMany(Visit::class);
    }

    /**
     * Get all leaves of the user
     */
    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }

    /**
     * Get all payrolls of the user
     */
    public function payrolls()
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Check if user is admin
     */
    public function isAdmin(): bool
    {
        return $this->role?->name === 'admin';
    }

    /**
     * Check if user is koordinator
     */
    public function isAtasan(): bool
    {
        return $this->role?->name === 'atasan';
    }

    /**
     * Check if user is sales
     */
    public function isKaryawan(): bool
    {
        return $this->role?->name === 'karyawan';
    }

    /**
     * Get role name
     */
    public function getRoleName(): string
    {
        return $this->role?->display_name ?? 'Tidak diketahui';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
