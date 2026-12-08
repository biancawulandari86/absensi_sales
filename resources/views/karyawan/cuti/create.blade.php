<x-app-layout>
    <x-slot name="header">Ajukan Cuti</x-slot>
    <div class="max-w-2xl mx-auto">
        <x-cuti-balances :balances="$balances" />
        <form action="{{ route('karyawan.cuti.store') }}" method="POST" enctype="multipart/form-data" class="glass-panel liquid-card rounded-3xl p-6 space-y-4"
              x-data="{ sel: '{{ old('leave_type_id') }}', types: @js($types->mapWithKeys(fn ($t) => [$t->id => ['att' => $t->requires_attachment, 'quota' => $t->quotaLabel()]])) }">
            @csrf
            <div>
                <x-input-label for="leave_type_id" value="Jenis cuti" />
                <select data-native id="leave_type_id" name="leave_type_id" x-model="sel" required class="glass-input w-full mt-1 dark:[color-scheme:dark]">
                    <option value="" class="dark:bg-slate-800">Pilih jenis cuti</option>
                    @foreach($types as $t)
                        <option value="{{ $t->id }}" class="dark:bg-slate-800">{{ $t->name }}</option>
                    @endforeach
                </select>
                <p x-show="sel && types[sel]" class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Kuota: <span x-text="sel && types[sel] ? types[sel].quota : ''"></span><span x-show="sel && types[sel] && types[sel].att"> · wajib lampiran bukti</span>
                </p>
                <x-input-error :messages="$errors->get('leave_type_id')" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach(['start_date' => 'Mulai', 'end_date' => 'Selesai'] as $name => $label)
                    <div>
                        <x-input-label :for="$name" :value="$label" />
                        <input type="date" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required class="glass-input w-full mt-1">
                        <x-input-error :messages="$errors->get($name)" />
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Yang dihitung hanya hari kerja Senin-Jumat. Tidak boleh lintas tahun.</p>
            <div>
                <x-input-label for="reason" value="Alasan" />
                <textarea id="reason" name="reason" rows="4" maxlength="500" required class="glass-input w-full mt-1">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
            <div>
                <x-input-label for="attachment" value="Lampiran bukti (foto atau PDF, maks 4MB)" />
                <input type="file" id="attachment" name="attachment" accept="image/jpeg,image/png,application/pdf" class="glass-input w-full mt-1">
                <x-input-error :messages="$errors->get('attachment')" />
            </div>
            <div class="flex justify-end gap-3">
                <a href="{{ route('karyawan.cuti.index') }}" class="btn-glass glass-panel">Batal</a>
                <button type="submit" class="btn-primary">Ajukan cuti</button>
            </div>
        </form>
    </div>
    <script>
        // Kecilkan foto HP sebelum kirim (batas ukuran request Vercel)
        document.getElementById('attachment').addEventListener('change', async (e) => {
            const input = e.target, file = input.files[0];
            if (!file || !file.type.startsWith('image/')) return;
            const button = input.form.querySelector('[type=submit]');
            button.disabled = true;
            try {
                const img = await createImageBitmap(file);
                const scale = Math.min(1, 1600 / Math.max(img.width, img.height));
                const canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * scale);
                canvas.height = Math.round(img.height * scale);
                const ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                const blob = await new Promise((done) => canvas.toBlob(done, 'image/jpeg', 0.8));
                const data = new DataTransfer();
                data.items.add(new File([blob], 'lampiran.jpg', { type: 'image/jpeg' }));
                input.files = data.files;
            } catch (err) {
                // Gagal kompres: kirim file asli, server tetap validasi
            } finally {
                button.disabled = false;
            }
        });
    </script>
</x-app-layout>
