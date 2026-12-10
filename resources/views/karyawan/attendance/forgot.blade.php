<x-app-layout>
    <x-slot name="header">Lupa Selesai Kerja</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">{{ $attendance->date->translatedFormat('l, d F Y') }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
            Check-in pukul {{ \Carbon\Carbon::parse($attendance->getRawOriginal('check_in'))->format('H:i') }}.
            Pilih tanggal dan jam kamu selesai kerja. Sistem otomatis menunjukkan apakah itu hari yang sama, besoknya, atau lusanya dari tanggal mulai kerja. Maksimal 24 jam dari mulai kerja dan tidak boleh di masa depan. Bisa diisi maksimal {{ \App\Models\Attendance::FORGOT_CHECKOUT_DAYS }} hari ke belakang. Tidak perlu foto atau lokasi, tetapi admin melihat tanda "pulang manual" beserta alasannya.
        </p>

        <form method="POST" action="{{ route(my_route_name('attendance.forgot.submit'), $attendance) }}" class="space-y-4">
            @csrf
            @php
                $ciTime = \Carbon\Carbon::parse($attendance->getRawOriginal('check_in'))->format('H:i');
                $minAt = $attendance->date->format('Y-m-d') . 'T' . $ciTime;
                $maxAt = min(now()->format('Y-m-d\TH:i'), $attendance->date->copy()->setTimeFromTimeString($ciTime)->addHours(24)->format('Y-m-d\TH:i'));
            @endphp
            <div x-data="{ v: '{{ old('end_at') }}', base: '{{ $attendance->date->format('Y-m-d') }}',
                    label() {
                        if (!this.v) return '';
                        const d = Math.round((new Date(this.v.slice(0,10)) - new Date(this.base)) / 86400000);
                        const t = ['Hari yang sama', 'Besoknya (+1 hari)', 'Lusanya (+2 hari)'][d];
                        return t ?? (d + ' hari setelah mulai kerja');
                    } }">
                <label for="end_at" class="block text-xs text-slate-500 dark:text-slate-400">Tanggal &amp; jam pulang</label>
                <input id="end_at" type="datetime-local" name="end_at" x-model="v" min="{{ $minAt }}" max="{{ $maxAt }}" required class="glass-input w-full mt-1">
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1" x-show="v" x-text="label()"></p>
                <x-input-error :messages="$errors->get('end_at')" class="mt-2" />
            </div>
            <div>
                <label for="reason" class="block text-xs text-slate-500 dark:text-slate-400">Alasan lupa selesai kerja</label>
                <textarea id="reason" name="reason" rows="3" required minlength="5" maxlength="500" class="glass-input w-full mt-1">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" class="mt-2" />
            </div>
            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn-primary">Simpan jam selesai</button>
                <a href="{{ route(my_route_name('attendance.index')) }}" class="btn-glass glass-panel">Batal</a>
            </div>
        </form>
    </div>
</x-app-layout>
