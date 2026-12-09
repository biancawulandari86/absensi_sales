@php
    $backRoute = $prefix . '.visits.index';
    $pts = [];
    $ci = ['lat' => $visit->check_in_latitude, 'lng' => $visit->check_in_longitude];
    $pts[] = ['lat' => $ci['lat'], 'lng' => $ci['lng'], 'label' => 'A', 'type' => $visit->is_off_location ? 'off' : 'start', 'title' => 'Check-in kunjungan', 'time' => $visit->check_in_at->format('H:i:s'), 'sub' => $visit->check_in_address];
    if ($visit->check_out_latitude !== null) {
        $pts[] = ['lat' => $visit->check_out_latitude, 'lng' => $visit->check_out_longitude, 'label' => 'B', 'type' => 'end', 'title' => 'Check-out kunjungan', 'time' => $visit->check_out_at?->format('H:i:s'), 'sub' => $visit->check_out_address];
    }
    $cust = $visit->customer;
    $pl = $visit->place();
    if ($cust && $pl['lat'] !== null && $pl['lng'] !== null) {
        $pts[] = ['lat' => $pl['lat'], 'lng' => $pl['lng'], 'label' => 'C', 'type' => 'visit', 'title' => 'Titik customer: ' . $visit->place_label, 'time' => null, 'sub' => $pl['address']];
    }
@endphp
<x-app-layout>
    <x-slot name="header">Detail Kunjungan</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <a href="{{ route($backRoute) }}" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">&larr; Kembali</a>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $visit->user->name }} &middot; {{ $visit->visit_date->translatedFormat('d M Y') }}</p>
                    <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $cust?->label ?? 'Customer' }}</h2>
                    @if($visit->customer_address_id)
                        <p class="text-sm text-slate-700 dark:text-slate-200 mt-1">Alamat: {{ $pl['label'] }}@if($pl['address']) &middot; {{ $pl['address'] }}@endif</p>
                    @endif
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $visit->purpose_label }}</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    @if($visit->isOngoing())
                        <span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Berjalan</span>
                    @else
                        <span class="badge bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">Selesai</span>
                    @endif
                    @if($visit->close_label)
                        <span class="badge bg-rose-400/20 text-rose-700 dark:text-rose-300 border-rose-400/30">{{ $visit->close_label }}</span>
                    @endif
                    @if($visit->is_off_location)
                        <span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Di luar lokasi</span>
                    @endif
                </div>
            </div>

            <dl class="grid grid-cols-2 md:grid-cols-4 gap-4 mt-6 text-sm">
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Check-in</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $visit->check_in_at->format('H:i:s') }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Check-out</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $visit->check_out_at?->format('H:i:s') ?? '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Durasi</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $visit->duration_minutes !== null ? $visit->duration_minutes . ' menit' : '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Jarak ke titik customer</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $visit->check_in_distance !== null ? \App\Support\Geo::format($visit->check_in_distance) : '-' }}</dd></div>
            </dl>

            @if($visit->close_label)
                <div class="mt-6 rounded-2xl border border-rose-400/30 bg-rose-400/10 p-4 text-sm text-rose-800 dark:text-rose-200">
                    <p class="font-medium">{{ $visit->close_label }}</p>
                    <p class="mt-1">{{ $visit->close_reason }}</p>
                    <p class="mt-1 text-xs opacity-80">Tanpa foto dan cek radius. Durasi tidak dihitung.</p>
                </div>
            @endif

            @if($visit->notes)
                <div class="mt-6">
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-1">Catatan</p>
                    <p class="text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ $visit->notes }}</p>
                </div>
            @endif
        </div>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Peta</h3>
            <x-route-map :points="$pts" :road="false" />
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">A = check-in, B = check-out, C = titik customer terdaftar.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Foto check-in</h3>
                @if($visit->check_in_photo_url)
                    <a href="{{ $visit->check_in_photo_url }}" target="_blank" rel="noopener"><img src="{{ $visit->check_in_photo_url }}" alt="Foto check-in kunjungan" class="rounded-2xl w-full"></a>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">{{ $visit->check_in_address }}</p>
                    @if($visit->check_in_accuracy)<p class="text-xs text-slate-500 dark:text-slate-400">Akurasi GPS &plusmn;{{ round($visit->check_in_accuracy) }} m</p>@endif
                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2 break-all">SHA-256: {{ $visit->check_in_photo_hash }}</p>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada foto.</p>
                @endif
            </div>
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Foto check-out</h3>
                @if($visit->check_out_photo_url)
                    <a href="{{ $visit->check_out_photo_url }}" target="_blank" rel="noopener"><img src="{{ $visit->check_out_photo_url }}" alt="Foto check-out kunjungan" class="rounded-2xl w-full"></a>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">{{ $visit->check_out_address }}</p>
                    @if($visit->check_out_accuracy)<p class="text-xs text-slate-500 dark:text-slate-400">Akurasi GPS &plusmn;{{ round($visit->check_out_accuracy) }} m</p>@endif
                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-2 break-all">SHA-256: {{ $visit->check_out_photo_hash }}</p>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum check-out.</p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
