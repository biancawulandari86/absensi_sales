<x-app-layout>
    <x-slot name="header">Dasbor Koordinator</x-slot>

    @php
        $in = $myAttendance?->check_in ? \Carbon\Carbon::parse($myAttendance->check_in)->format('H:i') : null;
        $out = $myAttendance?->check_out ? \Carbon\Carbon::parse($myAttendance->check_out)->format('H:i') : null;
    @endphp

    <div class="space-y-6">
        <x-forgot-checkout-banner />

        {{-- Status kerja koordinator sendiri + aksi berikutnya --}}
        <section aria-label="Status saya hari ini" class="glass-panel liquid-card rounded-3xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Saya hari ini, {{ now()->translatedFormat('l d F Y') }}</p>
                @if($myOngoing)
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Sedang kunjungan</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $myOngoing->place_label }}</p>
                @elseif($out)
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Kerja selesai</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Masuk {{ $in }} · pulang {{ $out }}</p>
                @elseif($in)
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Sedang bekerja</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Masuk {{ $in }}</p>
                @else
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Belum mulai kerja</p>
                @endif
            </div>
            <div class="flex flex-wrap gap-3">
                @if($myOngoing)
                    <a href="{{ route('atasan.saya.visits.check-out', $myOngoing) }}" class="btn-primary">Check-out kunjungan</a>
                    <a href="{{ route('atasan.saya.visits.close', $myOngoing) }}" class="btn-glass glass-panel">Lupa check-out?</a>
                @elseif($in && ! $out)
                    <a href="{{ route('atasan.saya.visits.create') }}" class="btn-primary">Mulai kunjungan</a>
                    <a href="{{ route('atasan.saya.attendance.check-out') }}" class="btn-glass glass-panel">Selesai kerja</a>
                @elseif(! $in)
                    <a href="{{ route('atasan.saya.attendance.check-in') }}" class="btn-primary">Mulai kerja sekarang</a>
                @endif
                <a href="{{ route('atasan.saya.bbm.create') }}" class="btn-glass glass-panel">Klaim BBM</a>
            </div>
        </section>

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
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Belum mulai kerja</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['none'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $counts['leave'] }} izin / cuti hari ini</p>
            </article>
            <a href="{{ route('atasan.cuti.index', ['status' => 'pending']) }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Menunggu persetujuan</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingIzin + $pendingCuti }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $pendingIzin }} izin · {{ $pendingCuti }} cuti</p>
            </a>
        </section>

        <x-kinerja :data="$kinerja" />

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
