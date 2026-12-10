<x-app-layout>
    <x-slot name="header">Mulai Kerja</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">Mulai kerja hari ini</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Tidak ada batas lokasi kantor. Lokasi GPS dan foto dicap waktu otomatis, lalu dikunci.</p>

        <x-capture-form :action="route(my_route_name('attendance.check-in.submit'))" label="MULAI KERJA" submit-text="Mulai Kerja Sekarang" facing="user">
            <x-slot name="fields">
                <div>
                    <x-input-label for="first_customer_id" value="Kunjungan pertama (opsional)" />
                    <select id="first_customer_id" name="first_customer_id" class="glass-input w-full mt-1">
                        <option value="">Belum tentukan</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) old('first_customer_id', $preselect ?? '') === (string) $c->id)>{{ $c->label }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Pilih customer yang mau dikunjungi dulu. Setelah mulai kerja langsung masuk ke form mulai kunjungan.</p>
                </div>
            </x-slot>
        </x-capture-form>
    </div>
</x-app-layout>
