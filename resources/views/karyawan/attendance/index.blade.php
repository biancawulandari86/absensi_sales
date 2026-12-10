<x-app-layout>
    <x-slot name="header">Absensi</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <x-forgot-checkout-banner />

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <h2 class="text-base font-medium text-slate-800 dark:text-white mb-4">Absensi hari ini</h2>

            @if($todayLeave)
                <p class="mb-4"><x-attendance-status :leave="$todayLeave" /></p>
            @endif

            @if($todayAttendance)
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Mulai kerja</p>
                        <p class="text-3xl font-semibold text-slate-800 dark:text-white">
                            {{ $todayAttendance->check_in ? \Carbon\Carbon::parse($todayAttendance->check_in)->format('H:i') : '-' }}
                        </p>
                        @if($todayAttendance->late_duration > 0)
                            <span class="badge mt-2 bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Telat {{ $todayAttendance->late_duration }} menit</span>
                        @endif
                        @if($todayAttendance->check_in_photo)
                            <a href="{{ Storage::disk('supabase')->url($todayAttendance->check_in_photo) }}" target="_blank" rel="noopener" class="block mt-3">
                                <img src="{{ Storage::disk('supabase')->url($todayAttendance->check_in_photo) }}" alt="Foto check-in" class="rounded-2xl w-full max-w-[220px]">
                            </a>
                        @endif
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Selesai kerja</p>
                        <p class="text-3xl font-semibold text-slate-800 dark:text-white">
                            {{ $todayAttendance->check_out ? \Carbon\Carbon::parse($todayAttendance->check_out)->format('H:i') : '-' }}
                        </p>
                        @if($todayAttendance->work_duration)
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Durasi kerja: {{ floor($todayAttendance->work_duration / 60) }}j {{ $todayAttendance->work_duration % 60 }}m</p>
                        @endif
                        @if($todayAttendance->check_out_photo)
                            <a href="{{ Storage::disk('supabase')->url($todayAttendance->check_out_photo) }}" target="_blank" rel="noopener" class="block mt-3">
                                <img src="{{ Storage::disk('supabase')->url($todayAttendance->check_out_photo) }}" alt="Foto check-out" class="rounded-2xl w-full max-w-[220px]">
                            </a>
                        @endif
                    </div>
                </div>
            @else
                <p class="text-sm text-slate-500 dark:text-slate-400">Belum ada absensi hari ini.</p>
            @endif

            <div class="mt-6 flex flex-wrap gap-3">
                @if($canCheckIn)
                    <a href="{{ route(my_route_name('attendance.check-in')) }}" class="btn-primary flex-1">Mulai Kerja</a>
                @endif
                @if($canCheckOut)
                    <a href="{{ route(my_route_name('visits.index')) }}" class="btn-glass glass-panel flex-1">Kunjungan hari ini</a>
                    <a href="{{ route(my_route_name('attendance.check-out')) }}" class="btn-primary flex-1">Selesai Kerja</a>
                @endif
                <a href="{{ route(my_route_name('attendance.history')) }}" class="btn-glass glass-panel flex-1">Riwayat</a>
            </div>
        </div>
    </div>
</x-app-layout>
