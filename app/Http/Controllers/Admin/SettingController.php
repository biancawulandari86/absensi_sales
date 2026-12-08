<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->keyBy('key');

        return view('admin.settings.index', compact('settings'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'face_recognition_enabled' => 'required|boolean',
            'face_recognition_threshold' => 'required|integer|min:0|max:100',
            'company_name' => 'required|string|max:255',
            'company_address' => 'required|string|max:500',
            'visit_radius' => 'required|integer|min:0',
        ]);

        foreach ($request->except('_token') as $key => $value) {
            $type = match($key) {
                'face_recognition_enabled' => 'boolean',
                'face_recognition_threshold', 'visit_radius' => 'integer',
                default => 'string',
            };

            Setting::set($key, $value, $type);
        }

        \App\Models\AuditLog::log('settings_updated', 'Setting', null);

        return redirect()
            ->route('admin.settings.index')
            ->with('success', 'Pengaturan berhasil diperbarui');
    }
}
