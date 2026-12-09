<x-app-layout>
    <x-slot name="header">Check-out Kunjungan</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <p class="text-xs text-slate-500 dark:text-slate-400">Kunjungan ke</p>
        <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $visit->place_label }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-6">Mulai {{ $visit->check_in_at->format('H:i') }} &middot; {{ $visit->purpose_label }}</p>

        @php $pl = $visit->place(); @endphp
        <div x-data="{
                radius: {{ (int) $radius }},
                c: {{ \Illuminate\Support\Js::from(['lat' => $pl['lat'], 'lng' => $pl['lng']]) }},
                origin: null,
                get dist() {
                    if (this.c.lat === null || !this.origin) return null;
                    const R = 6371000, r = Math.PI / 180;
                    const dLat = (this.c.lat - this.origin.lat) * r, dLng = (this.c.lng - this.origin.lng) * r;
                    const a = Math.sin(dLat / 2) ** 2 + Math.cos(this.origin.lat * r) * Math.cos(this.c.lat * r) * Math.sin(dLng / 2) ** 2;
                    return Math.round(2 * R * Math.asin(Math.min(1, Math.sqrt(a))));
                },
                get inRadius() { return this.radius <= 0 || (this.dist !== null && this.dist <= this.radius); },
             }" @geo.window="origin = $event.detail">
        <p x-show="radius > 0" x-cloak class="mb-6 text-xs"
           :class="dist === null ? 'text-slate-500 dark:text-slate-400' : (inRadius ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-600 dark:text-red-400')">
            @if($pl['lat'] !== null && $pl['lng'] !== null)
                <span x-show="dist === null">Ambil lokasi GPS untuk cek jarak. Check-out hanya bisa dalam radius <span x-text="radius"></span> m dari customer.</span>
                <span x-show="dist !== null" x-text="inRadius ? 'Jarak ' + dist + ' m. Dalam radius ' + radius + ' m, check-out bisa.' : 'Jarak ' + dist + ' m. Di luar radius ' + radius + ' m, check-out ditolak. Dekati lokasi customer.'"></span>
            @else
                <span class="text-amber-700 dark:text-amber-300">Alamat ini belum punya titik lokasi, check-out tidak bisa. Tambahkan titik lewat Edit customer / alamat.</span>
            @endif
        </p>
        <x-capture-form :action="route(my_route_name('visits.check-out.submit'), $visit)" label="VISIT OUT" :extra="$visit->place_label" submit-text="Selesaikan Kunjungan" facing="environment">
            <x-slot name="after">
                <div>
                    <x-input-label for="notes" value="Hasil / catatan kunjungan" />
                    <textarea id="notes" name="notes" rows="4" maxlength="2000" class="glass-input" placeholder="Mis. customer minta penawaran, follow up Senin depan">{{ old('notes') }}</textarea>
                    @error('notes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </x-slot>
        </x-capture-form>
        </div>
    </div>
</x-app-layout>
