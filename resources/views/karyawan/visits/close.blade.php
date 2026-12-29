<x-app-layout>
    <x-slot name="header">Tutup Kunjungan</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <p class="text-xs text-slate-500 dark:text-slate-400">Kunjungan ke</p>
        <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $visit->place_label }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-4">Mulai {{ $visit->check_in_at->translatedFormat('d M Y H:i') }} &middot; {{ $visit->purpose_label }}</p>

        <div class="mb-6 rounded-2xl border border-amber-400/30 bg-amber-400/10 p-4 text-xs text-amber-800 dark:text-amber-200">
            Pakai ini hanya kalau lupa check-out dan sudah pindah tempat. Tanpa foto dan tanpa cek lokasi. Kunjungan ditandai "Lupa check-out" dan durasinya tidak dihitung. Koordinator bisa melihat jumlahnya.
        </div>

        <form method="POST" action="{{ route(my_route_name('visits.close.submit'), $visit) }}" class="space-y-6">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="end_date" value="Tanggal selesai" />
                    <input id="end_date" type="date" name="end_date" required class="w-full glass-input mt-1"
                           value="{{ old('end_date', now()->format('Y-m-d')) }}">
                    @error('end_date')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <x-input-label for="end_time" value="Perkiraan jam selesai" />
                    <input id="end_time" type="time" name="end_time" required class="w-full glass-input mt-1"
                           value="{{ old('end_time', now()->format('H:i')) }}">
                    @error('end_time')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            @error('end_at')<p class="text-red-500 text-xs -mt-4">{{ $message }}</p>@enderror
            <div>
                <x-input-label for="reason" value="Alasan lupa check-out" />
                <textarea id="reason" name="reason" rows="3" required minlength="5" maxlength="500" class="glass-input" placeholder="Mis. langsung lanjut ke customer berikutnya, lupa check-out">{{ old('reason') }}</textarea>
                @error('reason')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <x-input-label for="notes" value="Hasil / catatan kunjungan (opsional)" />
                <textarea id="notes" name="notes" rows="3" maxlength="2000" class="glass-input">{{ old('notes') }}</textarea>
                @error('notes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button type="submit" class="btn-primary">Tutup Kunjungan</button>
                <a href="{{ route(my_route_name('visits.index')) }}" class="btn-glass glass-panel">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
