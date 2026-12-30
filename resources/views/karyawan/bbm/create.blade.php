@php
    $vehicleMap = $vehicles->mapWithKeys(fn ($v) => [$v->id => ['fuel' => $v->fuel_type, 'last' => (int) ($lastOdo[$v->id] ?? 0), 'kmpl' => $v->km_per_liter]]);
    $selectedVehicle = old('vehicle_id', $vehicles->count() === 1 ? $vehicles->first()->id : '');
@endphp
<x-app-layout>
    <x-slot name="header">Klaim BBM baru</x-slot>

    <div class="max-w-2xl mx-auto">
        @if($errors->any())
            <x-input-error :messages="$errors->all()" class="mb-4" />
        @endif

        <form action="{{ route(my_route_name('bbm.store')) }}" method="POST" enctype="multipart/form-data"
              x-data="{ vehicles: {{ \Illuminate\Support\Js::from($vehicleMap) }}, vid: '{{ $selectedVehicle }}', fuel: {{ \Illuminate\Support\Js::from(old('fuel_type', '')) }}, liters: '{{ old('liters') }}', total: '{{ old('total_amount') }}',
                        get v() { return this.vehicles[this.vid] || null; },
                        init() { if (!this.fuel && this.v) this.fuel = this.v.fuel; this.$watch('vid', () => { if (this.v) this.fuel = this.v.fuel; }); },
                        get price() { return (this.liters > 0 && this.total > 0) ? Math.round(this.total / this.liters) : null; } }"
              class="glass-panel liquid-card rounded-3xl p-6 space-y-4">
            @csrf

            <div>
                <x-input-label for="vehicle_id" value="Kendaraan" />
                <select id="vehicle_id" name="vehicle_id" x-model="vid" required class="w-full glass-input mt-1">
                    <option value="">Pilih kendaraan</option>
                    @foreach($vehicles as $v)
                        <option value="{{ $v->id }}">{{ $v->label }}</option>
                    @endforeach
                </select>
                <p x-show="v && v.last > 0" x-cloak class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Odometer klaim terakhir: <span x-text="v ? v.last.toLocaleString('id-ID') : ''"></span> km. Angka baru harus lebih besar.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="claim_date" value="Tanggal di nota" />
                    <input type="date" id="claim_date" name="claim_date" value="{{ old('claim_date', now()->toDateString()) }}" required class="glass-input w-full mt-1">
                </div>
                <div>
                    <x-input-label for="fuel_type" value="Jenis BBM" />
                    <select id="fuel_type" name="fuel_type" x-model="fuel" required class="glass-input w-full mt-1">
                        @foreach(\App\Models\Vehicle::FUEL_TYPES as $val => $text)
                            <option value="{{ $val }}">{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="liters" value="Jumlah liter" />
                    <input type="number" id="liters" name="liters" x-model="liters" step="0.01" min="0.5" max="500" inputmode="decimal" required class="glass-input w-full mt-1">
                </div>
                <div>
                    <x-input-label for="total_amount" value="Total bayar (Rp)" />
                    <input type="number" id="total_amount" name="total_amount" x-model="total" step="1" min="1000" inputmode="numeric" required class="glass-input w-full mt-1">
                    <p x-show="price" x-cloak class="text-xs text-slate-500 dark:text-slate-400 mt-1">Harga per liter: Rp <span x-text="price ? price.toLocaleString('id-ID') : ''"></span></p>
                </div>
            </div>

            <div>
                <x-input-label for="odometer_km" value="Angka kilometer (odometer) di nota / dashboard" />
                <input type="number" id="odometer_km" name="odometer_km" value="{{ old('odometer_km') }}" step="1" min="0" inputmode="numeric" required class="glass-input w-full mt-1">
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Isi sesuai angka yang terlihat di foto nota. Admin akan mencocokkan.</p>
            </div>

            <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                <input type="hidden" name="full_tank" value="0">
                <input type="checkbox" name="full_tank" value="1" @checked(old('full_tank', '1') == '1') class="h-5 w-5 shrink-0 rounded text-primary">
                Isi sampai penuh
            </label>

            <div>
                <x-input-label for="receipt" value="Foto nota BBM (jpg/png, maks 4 MB)" />
                <input type="file" id="receipt" name="receipt" accept="image/jpeg,image/png" required class="glass-input w-full mt-1">
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Foto harus jelas: tanggal, liter, total, dan angka kilometer terbaca.</p>
            </div>

            <div>
                <x-input-label for="notes" value="Catatan (opsional)" />
                <textarea id="notes" name="notes" rows="2" maxlength="1000" class="glass-input w-full mt-1">{{ old('notes') }}</textarea>
            </div>

            <div class="flex justify-end gap-3">
                <a href="{{ route(my_route_name('bbm.index')) }}" class="btn-glass glass-panel">Batal</a>
                <button type="submit" class="thumb-action btn-primary">Kirim klaim</button>
            </div>
        </form>
    </div>

    <script>
        // Kecilkan foto HP sebelum kirim (batas ukuran request Vercel)
        document.getElementById('receipt').addEventListener('change', async (e) => {
            const input = e.target, file = input.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const button = input.form.querySelector('[type=submit]');
            button.disabled = true;
            try {
                const img = await createImageBitmap(file);
                const scale = Math.min(1, 1800 / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.85));
                const data = new DataTransfer();
                data.items.add(new File([blob], 'nota.jpg', { type: 'image/jpeg' }));
                input.files = data.files;
            } catch (err) {
                // Gagal kompres: kirim file asli, server tetap validasi
            } finally {
                button.disabled = false;
            }
        });
    </script>
</x-app-layout>
