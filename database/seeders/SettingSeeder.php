<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            // Face recognition
            [
                'key' => 'face_recognition_enabled',
                'value' => 'true',
                'type' => 'boolean',
                'description' => 'Aktifkan pengenalan wajah untuk absensi',
            ],
            [
                'key' => 'face_recognition_threshold',
                'value' => '70',
                'type' => 'integer',
                'description' => 'Skor minimum pengenalan wajah (0-100)',
            ],
            
            // Kunjungan sales
            [
                'key' => 'visit_radius',
                'value' => '300',
                'type' => 'integer',
                'description' => 'Radius (meter) dari titik customer; check-in/out kunjungan wajib di dalam radius (0 = nonaktif)',
            ],

            // Company info
            [
                'key' => 'company_name',
                'value' => 'PT. Absensi Modern Indonesia',
                'type' => 'string',
                'description' => 'Nama perusahaan',
            ],
            [
                'key' => 'company_address',
                'value' => 'Jl. Sudirman No. 123, Jakarta',
                'type' => 'string',
                'description' => 'Alamat perusahaan',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }
}
