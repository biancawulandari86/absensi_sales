<x-app-layout>
    <x-slot name="header">Dasbor Admin</x-slot>

    @php
        $rp = fn ($v) => number_format((float) $v, 0, ',', '.');
    @endphp
    <div class="space-y-6">
        <section aria-label="Ringkasan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5">
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Hadir hari ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['present'] }} <span class="text-base font-normal text-slate-500">/ {{ $counts['total'] }} sales</span></p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $counts['visit'] }} sedang kunjungan</p>
            </article>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Belum mulai kerja</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $counts['none'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $counts['leave'] }} izin / cuti hari ini</p>
            </article>
            <a href="{{ route('admin.cuti.index', ['status' => 'pending']) }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Menunggu persetujuan</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingIzin + $pendingCuti }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $pendingIzin }} izin · {{ $pendingCuti }} cuti</p>
            </a>
            <a href="{{ route('admin.bbm.index', ['status' => 'pending']) }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Klaim BBM menunggu</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $pendingBbm }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">perlu review admin</p>
            </a>
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 min-w-0">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Payroll bulan ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5 truncate">Rp {{ $rp($monthlyPayroll) }}</p>
            </article>
        </section>

        <x-kinerja :data="$kinerja" />

        <x-visit-insights :insight="$insight" prefix="admin" />

        <section aria-label="Aktivitas" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <x-team-status :rows="$rows" class="lg:col-span-7" />

            <div class="lg:col-span-5 glass-panel liquid-card rounded-3xl p-6 flex flex-col">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Perlu persetujuan</h3>
                <div class="flex-1 space-y-1">
                    @forelse($pendingList as $l)
                        <a href="{{ $l->isCuti() ? route('admin.cuti.show', $l) : route('admin.leaves.show', $l) }}" class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-300/40 dark:border-white/10 last:border-0 hover:opacity-80">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ $l->user->name }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $l->isCuti() ? 'Cuti' : 'Izin' }}: {{ $l->typeLabel() }} · {{ $l->start_date->translatedFormat('d M') }} - {{ $l->end_date->translatedFormat('d M') }}</p>
                            </div>
                            <span class="text-xs text-primary shrink-0">Review</span>
                        </a>
                    @empty
                        <div class="min-h-[160px] flex items-center justify-center"><p class="text-sm text-slate-500 dark:text-slate-400">Tidak ada pengajuan menunggu.</p></div>
                    @endforelse
                </div>
            </div>
        </section>

        <section aria-label="Aksi cepat" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5">
            @foreach([
                [route('admin.users.create'), 'Tambah Karyawan', 'Buat akun baru', 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z'],
                [route('admin.payrolls.index'), 'Generate Payroll', 'Hitung gaji periode', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z'],
                [route('admin.cuti.balances'), 'Saldo Cuti', 'Atur kuota sales', 'M3 12a9 9 0 1018 0 9 9 0 00-18 0zm9-4v4l3 2'],
                [route('admin.reports.index'), 'Laporan', 'Export absensi & izin', 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
            ] as [$href, $title, $sub, $path])
                <a href="{{ $href }}" class="glass-panel liquid-card liquid-pill-btn glass-card-hover px-5 py-3.5 flex items-center gap-4 group">
                    <div class="w-11 h-11 rounded-full bg-gradient-to-br from-sky-400/25 to-blue-600/20 border border-sky-400/35 flex items-center justify-center text-primary dark:text-sky-300 shrink-0 group-hover:bg-primary group-hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="{{ $path }}" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </div>
                    <div>
                        <h4 class="text-sm font-medium text-slate-800 dark:text-white">{{ $title }}</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $sub }}</p>
                    </div>
                </a>
            @endforeach
        </section>
    </div>
</x-app-layout>
