<x-app-layout>
    <x-slot name="header">Check-out Kunjungan</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <p class="text-xs text-slate-500 dark:text-slate-400">Kunjungan ke</p>
        <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $visit->customer->label }}</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-6">Mulai {{ $visit->check_in_at->format('H:i') }} &middot; {{ $visit->purpose_label }}</p>

        <x-capture-form :action="route('karyawan.visits.check-out.submit', $visit)" label="VISIT OUT" :extra="$visit->customer->label" submit-text="Selesaikan Kunjungan" facing="environment">
            <x-slot name="after">
                <div>
                    <x-input-label for="notes" value="Hasil / catatan kunjungan" />
                    <textarea id="notes" name="notes" rows="4" maxlength="2000" class="glass-input" placeholder="Mis. customer minta penawaran, follow up Senin depan">{{ old('notes') }}</textarea>
                    @error('notes')<p class="text-red-500 text-xs mt-1">{{ $message }}</p>@enderror
                </div>
            </x-slot>
        </x-capture-form>
    </div>
</x-app-layout>
