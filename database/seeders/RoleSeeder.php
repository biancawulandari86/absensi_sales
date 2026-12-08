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
                'description' => 'Full access to all system features',
            ],
            [
                'name' => 'atasan',
                'display_name' => 'Supervisor',
                'description' => 'Approve izin tim, lihat kunjungan dan laporan tim',
            ],
            [
                'name' => 'karyawan',
                'display_name' => 'Employee',
                'description' => 'Check-in/out, kunjungan customer, ajukan izin',
            ],
        ];

        foreach ($roles as $role) {
            Role::create($role);
        }
    }
}
