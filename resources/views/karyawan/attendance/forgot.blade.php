<x-app-layout>
    <x-slot name="header">Lupa Check-out Kerja</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">{{ $attendance->date->translatedFormat('l, d F Y') }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
            Check-in pukul {{ \Carbon\Carbon::parse($attendance->getRawOriginal('check_in'))->format('H:i') }}.
            Isi jam kamu selesai kerja di hari itu. Bisa diisi maksimal {{ \App\Models\Attendance::FORGOT_CHECKOUT_DAYS }} hari ke belakang. Tidak perlu foto atau lokasi, tetapi admin melihat tanda "pulang manual" beserta alasannya.
        </p>

        <form method="POST" action="{{ route(my_route_name('attendance.forgot.submit'), $attendance) }}" class="space-y-4">
            @csrf
            <div>
                <label for="end_time" class="block text-xs text-slate-500 dark:text-slate-400">Jam pulang</label>
                <input id="end_time" type="time" name="end_time" value="{{ old('end_time') }}" required class="glass-input w-full mt-1">
                <x-input-error :messages="$errors->get('end_time')" class="mt-2" />
            </div>
            <div>
                <label for="reason" class="block text-xs text-slate-500 dark:text-slate-400">Alasan lupa check-out</label>
                <textarea id="reason" name="reason" rows="3" required minlength="5" maxlength="500" class="glass-input w-full mt-1">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Simpan check-out</button>
                <a href="{{ route(my_route_name('attendance.index')) }}" class="btn-glass glass-panel">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
