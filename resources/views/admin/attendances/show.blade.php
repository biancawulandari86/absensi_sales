<x-app-layout>
    <x-slot name="header">Detail Absensi</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <a href="{{ route('admin.attendances.index') }}" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">&larr; Kembali ke Absensi</a>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->user->employee_id }} &middot; {{ $attendance->user->position }}</p>
                    <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $attendance->user->name }}</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $attendance->date->translatedFormat('d F Y') }}</p>
                </div>
                @if($attendance->late_duration > 0)
                    <span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Telat {{ $attendance->late_duration }} menit</span>
                @else
                    <span class="badge bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">Tepat waktu</span>
                @endif
            </div>

            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 text-sm">
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Check-in</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i:s') : '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Check-out</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('H:i:s') : '-' }}</dd></div>
                @if($attendance->close_type === 'manual')<div class="col-span-2 md:col-span-4"><dt class="text-xs text-slate-500 dark:text-slate-400">Pulang manual (lupa check-out, tanpa foto/lokasi)</dt><dd class="font-medium text-amber-700 dark:text-amber-300">{{ $attendance->close_reason }}</dd></div>@endif
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Durasi kerja</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $attendance->work_duration ? floor($attendance->work_duration / 60) . 'j ' . ($attendance->work_duration % 60) . 'm' : '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Kunjungan</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $route['visit_count'] }}</dd></div>
            </dl>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6 text-sm">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Lokasi check-in</p>
                    <p class="text-slate-800 dark:text-white">{{ $attendance->check_in_address ?: '-' }}</p>
                    @if($attendance->check_in_latitude)<p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->check_in_latitude }}, {{ $attendance->check_in_longitude }}@if($attendance->check_in_accuracy) (&plusmn;{{ round($attendance->check_in_accuracy) }} m)@endif</p>@endif
                </div>
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Lokasi check-out</p>
                    <p class="text-slate-800 dark:text-white">{{ $attendance->check_out_address ?: '-' }}</p>
                    @if($attendance->check_out_latitude)<p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->check_out_latitude }}, {{ $attendance->check_out_longitude }}@if($attendance->check_out_accuracy) (&plusmn;{{ round($attendance->check_out_accuracy) }} m)@endif</p>@endif
                </div>
            </div>
        </div>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Rute hari ini</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Jarak: <span id="route-distance" class="font-medium text-slate-700 dark:text-slate-200">{{ $route['distance_text'] }} (garis lurus)</span></p>
            </div>
            <x-route-map :route="$route" size="gm-lg" distance-id="route-distance" />
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                <a href="{{ route('admin.visits.index', ['user_id' => $attendance->user_id, 'date' => $attendance->date->format('Y-m-d')]) }}" class="text-primary hover:underline">Lihat daftar kunjungan hari ini</a>
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Foto check-in</h3>
                @if($attendance->check_in_photo)
                    <a href="{{ Storage::disk('supabase')->url($attendance->check_in_photo) }}" target="_blank" rel="noopener"><img src="{{ Storage::disk('supabase')->url($attendance->check_in_photo) }}" alt="Foto check-in" class="rounded-2xl w-full"></a>
                    @if($attendance->check_in_photo_hash)<p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2 break-all">SHA-256: {{ $attendance->check_in_photo_hash }}</p>@endif
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada foto.</p>
                @endif
            </div>
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Foto check-out</h3>
                @if($attendance->check_out_photo)
                    <a href="{{ Storage::disk('supabase')->url($attendance->check_out_photo) }}" target="_blank" rel="noopener"><img src="{{ Storage::disk('supabase')->url($attendance->check_out_photo) }}" alt="Foto check-out" class="rounded-2xl w-full"></a>
                    @if($attendance->check_out_photo_hash)<p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2 break-all">SHA-256: {{ $attendance->check_out_photo_hash }}</p>@endif
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum check-out.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
