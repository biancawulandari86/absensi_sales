{{-- Tambah / edit alamat tambahan customer. Dipakai Admin (prefix admin) dan Sales (prefix karyawan). --}}
<x-app-layout>
    <x-slot name="header">{{ $address ? 'Edit Alamat' : 'Tambah Alamat' }}</x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <a href="{{ route($prefix . '.customers.show', $customer) }}" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">&larr; Kembali ke {{ $customer->label }}</a>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <form method="POST" action="{{ $action }}" class="space-y-5"
                  x-data="{
                      q: '', searching: false, msg: '',
                      async search() {
                          if (this.q.trim().length < 3) return;
                          this.searching = true; this.msg = '';
                          try {
                              const r = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(this.q));
                              const d = await r.json();
                              if (d.length) this.$refs.map._setPoint(parseFloat(d[0].lat), parseFloat(d[0].lon), 17);
                              else this.msg = 'Alamat tidak ditemukan. Klik langsung di peta.';
                          } catch (e) { this.msg = 'Pencarian gagal. Klik langsung di peta.'; }
                          this.searching = false;
                      },
                      here() {
                          if (!navigator.geolocation) { this.msg = 'GPS tidak didukung.'; return; }
                          navigator.geolocation.getCurrentPosition(
                              (p) => this.$refs.map._setPoint(p.coords.latitude, p.coords.longitude, 17),
                              (e) => { this.msg = 'Gagal ambil lokasi: ' + e.message; },
                              { enableHighAccuracy: true, timeout: 20000 });
                      },
                  }">
                @csrf
                @if($method !== 'POST') @method($method) @endif

                <div>
                    <x-input-label for="label" value="Nama alamat * (mis. Cabang Surabaya, Gudang, Toko 2)" />
                    <x-text-input id="label" name="label" :value="old('label', $address?->label)" required maxlength="100" />
                    @error('label')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <x-region-select :customer="$address" />

                <div>
                    <x-input-label for="address" value="Alamat lengkap (jalan, nomor, RT/RW, kelurahan/desa)" />
                    <textarea id="address" name="address" rows="2" maxlength="1000" class="glass-input">{{ old('address', $address?->address) }}</textarea>
                    @error('address')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <x-input-label value="Titik lokasi (klik peta atau geser pin)" />
                    <div class="flex flex-col sm:flex-row gap-2 mb-3">
                        <input type="text" x-model="q" @keydown.enter.prevent="search()" placeholder="Cari alamat / nama tempat" class="glass-input">
                        <button type="button" @click="search()" :disabled="searching" class="btn-glass glass-panel whitespace-nowrap">Cari</button>
                        <button type="button" @click="here()" class="btn-glass glass-panel whitespace-nowrap">Lokasi saya</button>
                    </div>
                    <p x-show="msg" x-text="msg" class="text-xs text-amber-700 dark:text-amber-300 mb-2"></p>
                    <div x-ref="map" class="glass-map" data-map="pick" data-lat-input="#latitude" data-lng-input="#longitude"
                         data-lat="{{ old('latitude', $address?->latitude) }}" data-lng="{{ old('longitude', $address?->longitude) }}"></div>
                    <div class="grid grid-cols-2 gap-4 mt-3">
                        <div>
                            <x-input-label for="latitude" value="Latitude" />
                            <x-text-input id="latitude" name="latitude" type="number" step="any" :value="old('latitude', $address?->latitude)" />
                            @error('latitude')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <x-input-label for="longitude" value="Longitude" />
                            <x-text-input id="longitude" name="longitude" type="number" step="any" :value="old('longitude', $address?->longitude)" />
                            @error('longitude')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Titik dipakai untuk rute A &rarr; B dan cek radius saat kunjungan ke alamat ini. Tanpa titik, alamat tidak bisa dikunjungi selama radius aktif.</p>
                </div>

                <div>
                    <x-input-label for="notes" value="Catatan" />
                    <textarea id="notes" name="notes" rows="3" maxlength="2000" class="glass-input">{{ old('notes', $address?->notes) }}</textarea>
                </div>

                @if($address)
                    <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $address->is_active)) class="rounded border-slate-400 text-primary focus:ring-primary/50">
                        Alamat aktif (nonaktif = tidak muncul di pilihan kunjungan)
                    </label>
                @endif

                <div class="flex gap-3">
                    <button type="submit" class="btn-primary">Simpan</button>
                    <a href="{{ route($prefix . '.customers.show', $customer) }}" class="btn-glass glass-panel">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
