@php $leave = $leave ?? null; @endphp
<form action="{{ $leave ? route('karyawan.leaves.update', $leave) : route('karyawan.leaves.store') }}" method="POST" enctype="multipart/form-data" class="glass-panel liquid-card rounded-3xl p-6 space-y-4">
    @csrf
    @if($leave) @method('PUT') @endif
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach(['start_date' => 'Mulai', 'end_date' => 'Selesai'] as $name => $label)
            <div>
                <x-input-label :for="$name" :value="$label" />
                <input type="date" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $leave?->$name->format('Y-m-d')) }}" required class="glass-input w-full mt-1">
                <x-input-error :messages="$errors->get($name)" />
            </div>
        @endforeach
    </div>
    <div>
        <x-input-label for="type" value="Jenis izin" />
        <select id="type" name="type" required class="glass-input w-full mt-1">
            <option value="">Pilih jenis</option>
            @foreach(\App\Models\Leave::IZIN_TYPES as $val => $text)
                <option value="{{ $val }}" @selected(old('type', $leave?->type) === $val)>{{ $text }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('type')" />
    </div>
    <div>
        <x-input-label for="reason" value="Alasan" />
        <textarea id="reason" name="reason" rows="4" maxlength="500" required class="glass-input w-full mt-1">{{ old('reason', $leave?->reason) }}</textarea>
        <x-input-error :messages="$errors->get('reason')" />
    </div>
    <div>
        <x-input-label for="attachment" value="Surat dokter / lampiran (foto atau PDF, maks 4MB)" />
        <input type="file" id="attachment" name="attachment" accept="image/jpeg,image/png,application/pdf" class="glass-input w-full mt-1">
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Sakit tanpa surat dokter dipotong gaji. Untuk cuti, pakai menu Cuti.</p>
        @if($leave?->attachment)
            <a href="{{ $leave->getAttachmentUrl() }}" target="_blank" rel="noopener" class="text-xs text-primary hover:underline">Lampiran sekarang</a>
        @endif
        <x-input-error :messages="$errors->get('attachment')" />
    </div>
    <div class="flex justify-end gap-3">
        <a href="{{ route('karyawan.leaves.index') }}" class="btn-glass glass-panel">Batal</a>
        <button type="submit" class="btn-primary">{{ $leave ? 'Simpan' : 'Ajukan izin' }}</button>
    </div>
</form>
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
