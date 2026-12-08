<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'admin',
                'display_name' => 'Administrator',
                'description' => 'Akses penuh ke semua fitur sistem',
            ],
            [
                'name' => 'atasan',
                'display_name' => 'Atasan',
                'description' => 'Approve izin tim, lihat kunjungan dan laporan tim',
            ],
            [
                'name' => 'karyawan',
                'display_name' => 'Karyawan',
                'description' => 'Check-in/out, kunjungan customer, ajukan izin',
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
