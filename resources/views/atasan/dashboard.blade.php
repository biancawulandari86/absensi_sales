<x-app-layout>
    <x-slot name="header">Dasbor Atasan</x-slot>

    <div class="space-y-6">
        <section aria-label="Ringkasan tim" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Tim saya</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['total'] }} <span class="text-base font-normal text-slate-500">sales</span></p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Hadir hari ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['present'] }} <span class="text-base font-normal text-slate-500">/ {{ $counts['total'] }}</span></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $counts['visit'] }} sedang kunjungan</p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Belum check-in</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['none'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $counts['leave'] }} izin / cuti hari ini</p>
            </article>
            <a href="{{ route('atasan.cuti.index', ['status' => 'pending']) }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Menunggu persetujuan</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingIzin + $pendingCuti }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $pendingIzin }} izin · {{ $pendingCuti }} cuti</p>
            </a>
        </section>

        <x-visit-insights :insight="$insight" prefix="atasan" />

        <section aria-label="Aktivitas tim" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <x-team-status :rows="$rows" title="Status tim hari ini" :link="route('atasan.team-attendance.index')" class="lg:col-span-7" />

            <div class="lg:col-span-5 glass-panel liquid-card rounded-3xl p-6 flex flex-col">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Perlu persetujuan</h3>
                <div class="flex-1 space-y-1">
                    @forelse($pendingList as $l)
                        <a href="{{ $l->isCuti() ? route('atasan.cuti.show', $l) : route('atasan.leaves.show', $l) }}" class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-300/40 dark:border-white/10 last:border-0 hover:opacity-80">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ $l->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $l->isCuti() ? 'Cuti' : 'Izin' }}: {{ $l->typeLabel() }} · {{ $l->start_date->translatedFormat('d M') }} - {{ $l->end_date->translatedFormat('d M') }} · {{ $l->days }} hari</p>
                            </div>
                            <span class="text-xs text-primary shrink-0">Review</span>
                        </a>
                    @empty
                        <div class="min-h-[160px] flex items-center justify-center"><p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada pengajuan menunggu.</p></div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
