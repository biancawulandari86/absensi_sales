<x-app-layout>
    <x-slot name="header">Supervisor Dashboard</x-slot>

    <div class="space-y-6">
        {{-- KPI tim hari ini --}}
        <section aria-label="Team today" class="grid grid-cols-2 xl:grid-cols-4 gap-5">
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Tim saya</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $teamStats['total_team'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">sales</p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Check-in hari ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $teamStats['checked_in'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">dari {{ $teamStats['total_team'] }}</p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Terlambat hari ini</p>
                <p class="text-3xl font-semibold text-amber-600 dark:text-amber-400 mt-1.5">{{ $teamStats['late'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">sales</p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pending approval</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingLeaves }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">izin menunggu persetujuan</p>
            </article>
        </section>

        {{-- Kunjungan: filter minggu/bulan, ranking, kalender --}}
        <x-visit-insights :insight="$insight" prefix="atasan" />

        {{-- Absensi tim hari ini --}}
        <section class="glass-panel liquid-card rounded-3xl p-6" aria-label="Today's team attendance">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Absensi tim hari ini</h3>
                <a href="{{ route('atasan.team-attendance.index') }}" class="text-xs text-primary hover:underline">Lihat semua</a>
            </div>
            @php $byUser = $todayAttendances->keyBy('user_id'); @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Sales</th>
                            <th class="py-2 pr-4 font-medium">Check in</th>
                            <th class="py-2 pr-4 font-medium">Check out</th>
                            <th class="py-2 font-medium">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                        @forelse($subordinates as $sub)
                            @php $a = $byUser->get($sub->id); @endphp
                            <tr>
                                <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $sub->name }}<span class="block text-xs text-slate-500 dark:text-slate-400">{{ $sub->position }}</span></td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $a && $a->check_in ? \Carbon\Carbon::parse($a->check_in)->format('H:i') : '-' }}</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $a && $a->check_out ? \Carbon\Carbon::parse($a->check_out)->format('H:i') : '-' }}</td>
                                <td class="py-3">
                                    <x-attendance-status :attendance="$a" :leave="$todayLeaves[$sub->id][today()->toDateString()] ?? null" />
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada sales di tim kamu. Admin atur di Users &rarr; Supervisor.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Approval pending --}}
        <section class="grid grid-cols-1 gap-6" aria-label="Pending approvals">
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-medium text-slate-800 dark:text-white">Izin pending</h3>
                    <a href="{{ route('atasan.leaves.index') }}" class="text-xs text-primary hover:underline">Lihat semua</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentLeaves as $leave)
                        <div class="flex items-center justify-between gap-3 py-2 border-b border-slate-300/40 dark:border-white/10 last:border-0">
                            <div class="min-w-0">
                                <p class="text-sm text-slate-800 dark:text-white truncate">{{ $leave->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $leave->start_date->format('d M') }} - {{ $leave->end_date->format('d M Y') }} &middot; {{ $leave->days }} hari &middot; {{ $leave->typeLabel() }}</p>
                            </div>
                            <a href="{{ route('atasan.leaves.show', $leave) }}" class="act-btn act-view">Review</a>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500 dark:text-slate-400 text-center py-4">Tidak ada izin pending</p>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
