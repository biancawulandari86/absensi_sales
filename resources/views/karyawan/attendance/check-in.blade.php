<x-app-layout>
    <x-slot name="header">Check In Kerja</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">Mulai kerja hari ini</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-6">Tidak ada batas lokasi kantor. Lokasi GPS dan foto dicap waktu otomatis, lalu dikunci.</p>

        <x-capture-form :action="route('karyawan.attendance.check-in.submit')" label="CHECK-IN" submit-text="Check In Sekarang" facing="user" />
    </div>
</x-app-layout>
