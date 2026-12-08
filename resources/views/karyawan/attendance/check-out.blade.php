<x-app-layout>
    <x-slot name="header">Check-out Kerja</x-slot>

    <div class="max-w-2xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        <h2 class="text-base font-medium text-slate-800 dark:text-white mb-1">Selesai kerja</h2>
        <p class="text-xs text-slate-500 dark:text-slate-400 mb-4">
            Check-in hari ini pukul {{ \Carbon\Carbon::parse($todayAttendance->check_in)->format('H:i') }}.
            Selesaikan semua kunjungan yang berjalan sebelum check-out.
        </p>

        <x-capture-form :action="route(my_route_name('attendance.check-out.submit'))" label="CHECK-OUT" submit-text="Check Out Sekarang" facing="user" />
    </div>
</x-app-layout>
