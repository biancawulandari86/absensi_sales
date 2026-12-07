<x-app-layout>
    <x-slot name="header">Admin Dashboard</x-slot>

    <div class="space-y-6">
        <!-- KPI -->
        <section aria-label="Key Performance Indicators" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Total Employees</p>
                    <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $totalKaryawan }}</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-400/25 to-blue-600/20 border border-sky-400/35 flex items-center justify-center text-primary dark:text-sky-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </article>

            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Today's Attendance</p>
                    <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $todayAttendances }}</p>
                    <p class="text-xs font-medium text-amber-600 dark:text-amber-400 mt-1">{{ $todayLate }} late</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-400/25 to-teal-500/20 border border-emerald-400/35 flex items-center justify-center text-emerald-600 dark:text-emerald-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </article>

            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Pending Approvals</p>
                    <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingOvertimes + $pendingLeaves }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">OT: {{ $pendingOvertimes }} | Leave: {{ $pendingLeaves }}</p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400/25 to-orange-500/20 border border-amber-400/35 flex items-center justify-center text-amber-600 dark:text-amber-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </article>

            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 flex items-center justify-between">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">This Month Payroll</p>
                    <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5 truncate">Rp {{ number_format($monthlyPayroll, 0, ',', '.') }}</p>
                </div>
                <div class="w-12 h-12 shrink-0 rounded-2xl bg-gradient-to-br from-indigo-400/25 to-violet-500/20 border border-indigo-400/35 flex items-center justify-center text-indigo-600 dark:text-indigo-300">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
            </article>
        </section>

        <x-visit-insights :insight="$insight" prefix="admin" />

        <!-- Attendance + recent -->
        <section aria-label="Attendance Overview" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-5">Last 7 Days Attendance</h3>
                <div class="space-y-4">
                    @foreach($last7Days as $day)
                        <div>
                            <div class="flex justify-between text-xs font-medium text-slate-600 dark:text-slate-300 mb-1.5">
                                <span>{{ $day['date'] }}</span>
                                <span class="text-slate-800 dark:text-slate-200">{{ $day['count'] }} / {{ $totalKaryawan }}</span>
                            </div>
                            <div class="w-full h-2.5 rounded-full bg-slate-300/60 dark:bg-slate-800/60 border border-slate-400/30 dark:border-white/15 overflow-hidden">
                                <div class="h-full bg-primary rounded-full" style="width: {{ $totalKaryawan > 0 ? ($day['count'] / $totalKaryawan * 100) : 0 }}%"></div>
                            </div>
                            @if($day['late'] > 0)
                                <p class="text-xs text-amber-600 dark:text-amber-400 mt-1">{{ $day['late'] }} late</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 glass-panel liquid-card rounded-3xl p-6 flex flex-col">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Recent Check-ins</h3>
                <div class="flex-1 space-y-1">
                    @forelse($recentAttendances as $attendance)
                        <div class="flex items-center justify-between py-2.5 border-b border-slate-300/40 dark:border-white/10 last:border-0">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 shrink-0 rounded-full liquid-avatar text-white flex items-center justify-center text-sm font-medium">
                                    {{ strtoupper(substr($attendance->user->name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ $attendance->user->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $attendance->created_at->diffForHumans() }}</p>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-sm font-medium text-slate-800 dark:text-white">
                                    {{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('H:i') : '-' }}
                                </p>
                                @if($attendance->late_duration > 0)
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-amber-400/20 text-amber-700 dark:text-amber-300 border border-amber-400/30">Late</span>
                                @else
                                    <span class="text-xs px-2 py-0.5 rounded-full bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border border-emerald-400/30">On Time</span>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="h-full min-h-[220px] flex items-center justify-center">
                            <p class="text-sm text-slate-500 dark:text-slate-400">No recent attendance</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>

        <!-- Quick actions -->
        <section aria-label="Quick Actions" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            <a href="{{ route('admin.users.create') }}" class="glass-panel liquid-card liquid-pill-btn glass-card-hover px-5 py-3.5 flex items-center gap-4 group">
                <div class="w-11 h-11 rounded-full bg-gradient-to-br from-sky-400/25 to-blue-600/20 border border-sky-400/35 flex items-center justify-center text-primary dark:text-sky-300 shrink-0 group-hover:bg-primary group-hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-slate-800 dark:text-white">Add New Employee</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Create new user account</p>
                </div>
            </a>

            <a href="{{ route('admin.reports.index') }}" class="glass-panel liquid-card liquid-pill-btn glass-card-hover px-5 py-3.5 flex items-center gap-4 group">
                <div class="w-11 h-11 rounded-full bg-gradient-to-br from-indigo-400/25 to-violet-500/20 border border-indigo-400/35 flex items-center justify-center text-indigo-600 dark:text-indigo-300 shrink-0 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div>
                    <h4 class="text-sm font-medium text-slate-800 dark:text-white">Generate Reports</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Export attendance reports</p>
                </div>
            </a>
        </section>
    </div>
</x-app-layout>
