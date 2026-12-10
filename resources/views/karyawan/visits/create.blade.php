@php
    // Tiap customer: daftar titik (alamat utama + alamat tambahan aktif). id null = utama.
    $customerMap = $customers->mapWithKeys(fn ($c) => [$c->id => [
        'label' => $c->label,
        'places' => $c->visitPlaces(),
    ]]);
@endphp
<x-app-layout>
    <x-slot name="header">Mulai Kunjungan</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        @if($customers->isEmpty())
            @if(auth()->user()->isAtasan())
                <p class="text-sm text-slate-600 dark:text-slate-300">Belum ada customer aktif milik sales bawahan Anda.</p>
            @else
                <p class="text-sm text-slate-600 dark:text-slate-300">Belum ada customer aktif.</p>
                <a href="{{ route('karyawan.customers.create') }}" class="btn-primary mt-4">Tambah Customer</a>
            @endif
        @else
            <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">Check-in di lokasi customer</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Pilih customer, lalu ambil GPS dan foto di lokasi. Foto dicap waktu otomatis.</p>

            <div x-data="{
                    customers: {{ \Illuminate\Support\Js::from($customerMap) }},
                    cid: '{{ old('customer_id', $selected) }}',
                    pid: '{{ old('customer_address_id', $selectedAddress) }}',
                    origin: null,
                    radius: {{ (int) $radius }},
                    get cust() { return this.customers[this.cid] || null; },
                    get places() { return this.cust ? this.cust.places : []; },
                    // titik terpilih: alamat tambahan sesuai pid, atau alamat utama (pid kosong / tidak ditemukan)
                    get c() {
                        if (!this.cust) return null;
                        const p = this.places.find(x => String(x.id ?? '') === String(this.pid)) || this.places[0];
                        return { label: this.cust.label + (p.id === null ? '' : ' - ' + p.label), lat: p.lat, lng: p.lng, address: p.address };
                    },
                    get hasPoint() { return this.c && this.c.lat !== null; },
                    get dist() {
                        if (!this.hasPoint || !this.origin) return null;
                        const R = 6371000, r = Math.PI / 180;
                        const dLat = (this.c.lat - this.origin.lat) * r, dLng = (this.c.lng - this.origin.lng) * r;
                        const a = Math.sin(dLat / 2) ** 2 + Math.cos(this.origin.lat * r) * Math.cos(this.c.lat * r) * Math.sin(dLng / 2) ** 2;
                        return Math.round(2 * R * Math.asin(Math.min(1, Math.sqrt(a))));
                    },
                    get inRadius() { return this.radius <= 0 || (this.dist !== null && this.dist <= this.radius); },
                    sync() {
                        const el = document.getElementById('ab-map');
                        if (!el || !el._setB) return;
                        if (this.hasPoint) el._setB(this.c.lat, this.c.lng, this.c.label); else el._clearB();
                    },
                    // alamat utama tanpa titik tapi ada alamat tambahan bertitik: pilih yang bertitik otomatis
                    autoPick() {
                        const first = this.places[0];
                        if (first && first.lat === null) {
                            const f = this.places.find(x => x.lat !== null);
                            if (f && f.id !== null) { this.pid = String(f.id); return; }
                        }
                        if (!this.places.some(x => String(x.id ?? '') === String(this.pid))) this.pid = '';
                    },
                    pickCustomer() { this.pid = ''; this.autoPick(); this.$nextTick(() => this.sync()); },
                    get gmaps() {
                        if (!this.hasPoint) return '#';
                        return 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' + this.c.lat + ',' + this.c.lng + (this.origin ? '&origin=' + this.origin.lat + ',' + this.origin.lng : '');
                    },
                 }"
                 x-init="$nextTick(() => { autoPick(); sync(); })"
                 @geo.window="origin = $event.detail">

                {{-- Peta A -> B --}}
                <div x-show="hasPoint" x-cloak class="mb-6">
                    <div class="flex items-center justify-between mb-2">
                        <x-input-label value="Rute ke customer (A = posisi Anda, B = customer)" class="!mb-0" />
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jarak: <span id="ab-distance" class="font-medium text-slate-700 dark:text-slate-200">-</span></p>
                    </div>
                    <div id="ab-map" class="glass-map gm-sm" data-map="ab" data-distance-target="#ab-distance"></div>
                    <a :href="gmaps" target="_blank" rel="noopener" class="btn-glass glass-panel mt-3 w-full text-sm">Buka navigasi di Google Maps</a>
                </div>
                <p x-show="cid && !hasPoint" x-cloak class="mb-6 text-xs text-amber-700 dark:text-amber-300">Alamat ini belum punya titik lokasi, jadi check-in tidak bisa. Tambahkan titik lewat Edit customer / alamat.</p>
                <p x-show="hasPoint && radius > 0" x-cloak class="mb-6 text-xs"
                   :class="dist === null ? 'text-slate-500 dark:text-slate-400' : (inRadius ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-600 dark:text-red-400')">
                    <span x-show="dist === null">Ambil lokasi GPS untuk cek jarak. Check-in hanya bisa dalam radius <span x-text="radius"></span> m dari customer.</span>
                    <span x-show="dist !== null" x-text="inRadius ? 'Jarak ' + dist + ' m. Dalam radius ' + radius + ' m, check-in bisa.' : 'Jarak ' + dist + ' m. Di luar radius ' + radius + ' m, check-in ditolak. Dekati lokasi customer.'"></span>
                </p>

                <x-capture-form :action="route(my_route_name('visits.store'))" label="CHECK-IN" submit-text="Check-in Kunjungan" facing="environment">
                    <x-slot name="fields">
                        <div>
                            <x-input-label for="customer_id" value="Customer" />
                            <select id="customer_id" name="customer_id" x-model="cid" @change="pickCustomer()" required class="w-full glass-input">
                                <option value="">Pilih customer</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('customer_id', $selected) === (string) $c->id) @disabled($radius > 0 && !$c->hasAnyCoordinates())>{{ $c->label }}{{ $c->addresses->where('is_active', true)->count() ? ' (' . (1 + $c->addresses->where('is_active', true)->count()) . ' alamat)' : '' }}{{ $radius > 0 && !$c->hasAnyCoordinates() ? ' (belum ada titik lokasi)' : '' }}</option>
                                @endforeach
                            </select>
                            @error('customer_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        {{-- Pilih alamat: muncul hanya bila customer punya lebih dari satu alamat --}}
                        <div x-show="places.length > 1" x-cloak>
                            <x-input-label for="customer_address_id" value="Alamat yang dikunjungi" />
                            <select id="customer_address_id" name="customer_address_id" x-model="pid" @change="$nextTick(() => sync())" class="w-full glass-input">
                                <template x-for="p in places" :key="p.id ?? 'main'">
                                    <option :value="p.id ?? ''" :selected="String(p.id ?? '') === String(pid)" :disabled="radius > 0 && p.lat === null" x-text="p.label + (p.lat === null ? ' (belum ada titik lokasi)' : '')"></option>
                                </template>
                            </select>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-text="c && c.address ? c.address : ''"></p>
                            @error('customer_address_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <x-input-label for="purpose" value="Tujuan" />
                            <select id="purpose" name="purpose" required class="w-full glass-input">
                                @foreach(\App\Models\Visit::PURPOSES as $key => $text)
                                    <option value="{{ $key }}" @selected(old('purpose', 'visit') === $key)>{{ $text }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot>
                </x-capture-form>
            </div>
        @endif
    </div>
</x-app-layout>
