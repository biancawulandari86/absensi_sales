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
                'description' => 'Enable face recognition for attendance',
            ],
            [
                'key' => 'face_recognition_threshold',
                'value' => '70',
                'type' => 'integer',
                'description' => 'Minimum face recognition score (0-100)',
            ],
            
            // Kunjungan sales
            [
                'key' => 'visit_radius',
                'value' => '300',
                'type' => 'integer',
                'description' => 'Radius (meter) dari titik customer; di luar itu kunjungan ditandai off-location',
            ],

            // Company info
            [
                'key' => 'company_name',
                'value' => 'PT. Absensi Modern Indonesia',
                'type' => 'string',
                'description' => 'Company name',
            ],
            [
                'key' => 'company_address',
                'value' => 'Jl. Sudirman No. 123, Jakarta',
                'type' => 'string',
                'description' => 'Company address',
            ],
        ];

        foreach ($settings as $setting) {
            Setting::create($setting);
        }
    }
}
