{{-- Form customer dipakai Sales (prefix karyawan) dan Admin (prefix admin + $owners untuk pilih sales pemilik) --}}
@php $prefix = $prefix ?? 'karyawan'; $owners = $owners ?? null; @endphp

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

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <x-input-label for="name" value="Nama customer *" />
            <x-text-input id="name" name="name" :value="old('name', $customer?->name)" required maxlength="255" />
            @error('name')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
        <div>
            <x-input-label for="company" value="Perusahaan / toko" />
            <x-text-input id="company" name="company" :value="old('company', $customer?->company)" maxlength="255" />
        </div>
        <div>
            <x-input-label for="pic_name" value="PIC" />
            <x-text-input id="pic_name" name="pic_name" :value="old('pic_name', $customer?->pic_name)" maxlength="255" />
        </div>
        <div>
            <x-input-label for="phone" value="Telepon" />
            <x-text-input id="phone" name="phone" type="tel" :value="old('phone', $customer?->phone)" maxlength="50" />
        </div>
    </div>

    @if($owners !== null)
        <div>
            <x-input-label for="user_id" value="Sales pemilik" />
            <select id="user_id" name="user_id" class="w-full glass-input">
                <option value="">Pool (semua sales boleh kunjungi)</option>
                @foreach($owners as $o)
                    <option value="{{ $o->id }}" @selected((string) old('user_id', $customer?->user_id) === (string) $o->id)>{{ $o->name }} ({{ $o->employee_id }})</option>
                @endforeach
            </select>
            @error('user_id')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
        </div>
    @endif

    <x-region-select :customer="$customer" />

    <div>
        <x-input-label for="address" value="Alamat lengkap (jalan, nomor, RT/RW, kelurahan/desa)" />
        <textarea id="address" name="address" rows="2" maxlength="1000" class="glass-input">{{ old('address', $customer?->address) }}</textarea>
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
             data-lat="{{ old('latitude', $customer?->latitude) }}" data-lng="{{ old('longitude', $customer?->longitude) }}"></div>
        <div class="grid grid-cols-2 gap-4 mt-3">
            <div>
                <x-input-label for="latitude" value="Latitude" />
                <x-text-input id="latitude" name="latitude" type="number" step="any" :value="old('latitude', $customer?->latitude)" />
                @error('latitude')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <x-input-label for="longitude" value="Longitude" />
                <x-text-input id="longitude" name="longitude" type="number" step="any" :value="old('longitude', $customer?->longitude)" />
                @error('longitude')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Titik dipakai untuk rute A &rarr; B dan menghitung jarak saat kunjungan. Boleh dikosongkan.</p>
    </div>

    <div>
        <x-input-label for="notes" value="Catatan" />
        <textarea id="notes" name="notes" rows="3" maxlength="2000" class="glass-input">{{ old('notes', $customer?->notes) }}</textarea>
    </div>

    @if($customer)
        <label class="inline-flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $customer->is_active)) class="rounded border-slate-400 text-primary focus:ring-primary/50">
            Customer aktif
        </label>
    @endif

    <div class="flex gap-3">
        <button type="submit" class="btn-primary">Simpan</button>
        <a href="{{ $customer ? route($prefix . '.customers.show', $customer) : route($prefix . '.customers.index') }}" class="btn-glass glass-panel">Batal</a>
    </div>
</form>
