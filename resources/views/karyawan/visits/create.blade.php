@php
    $customerMap = $customers->mapWithKeys(fn ($c) => [$c->id => [
        'label' => $c->label,
        'lat' => $c->latitude,
        'lng' => $c->longitude,
        'address' => $c->address,
    ]]);
@endphp
<x-app-layout>
    <x-slot name="header">Mulai Kunjungan</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        @if($customers->isEmpty())
            <p class="text-sm text-slate-600 dark:text-slate-300">Belum ada customer aktif.</p>
            <a href="{{ route('karyawan.customers.create') }}" class="btn-primary mt-4">Tambah Customer</a>
        @else
            <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">Check-in di lokasi customer</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Pilih customer, lalu ambil GPS dan foto di lokasi. Foto dicap waktu otomatis.</p>

            <div x-data="{
                    customers: {{ \Illuminate\Support\Js::from($customerMap) }},
                    cid: '{{ old('customer_id', $selected) }}',
                    origin: null,
                    get c() { return this.customers[this.cid] || null; },
                    get hasPoint() { return this.c && this.c.lat !== null; },
                    sync() {
                        const el = document.getElementById('ab-map');
                        if (!el || !el._setB) return;
                        if (this.hasPoint) el._setB(this.c.lat, this.c.lng, this.c.label); else el._clearB();
                    },
                    get gmaps() {
                        if (!this.hasPoint) return '#';
                        return 'https://www.google.com/maps/dir/?api=1&travelmode=driving&destination=' + this.c.lat + ',' + this.c.lng + (this.origin ? '&origin=' + this.origin.lat + ',' + this.origin.lng : '');
                    },
                 }"
                 x-init="$nextTick(() => sync())"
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
                <p x-show="cid && !hasPoint" x-cloak class="mb-6 text-xs text-amber-700 dark:text-amber-300">Customer ini belum punya titik lokasi. Kunjungan tetap bisa dicatat, tapi jarak tidak dihitung. Tambahkan titik lewat Edit customer.</p>

                <x-capture-form :action="route('karyawan.visits.store')" label="VISIT IN" submit-text="Check-in Kunjungan" facing="environment">
                    <x-slot name="fields">
                        <div>
                            <x-input-label for="customer_id" value="Customer" />
                            <select id="customer_id" name="customer_id" x-model="cid" @change="$nextTick(() => sync())" required class="w-full glass-input">
                                <option value="">Pilih customer</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" @selected((string) old('customer_id', $selected) === (string) $c->id)>{{ $c->label }}</option>
                                @endforeach
                            </select>
                            @error('customer_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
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
