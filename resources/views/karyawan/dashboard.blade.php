<x-app-layout>
    <x-slot name="header">Dasbor</x-slot>

    @php
        $in = $todayAttendance?->check_in ? \Carbon\Carbon::parse($todayAttendance->check_in)->format('H:i') : null;
        $out = $todayAttendance?->check_out ? \Carbon\Carbon::parse($todayAttendance->check_out)->format('H:i') : null;
    @endphp

    <div class="space-y-6">
        @if($announcements->isNotEmpty())
            <section aria-label="Pengumuman" class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-2">Pengumuman</h3>
                <div class="divide-y divide-slate-300/40 dark:divide-white/10">
                    @foreach($announcements as $a)
                        <article class="py-4 first:pt-2 last:pb-0">
                            <p class="font-semibold text-slate-800 dark:text-white break-words">{{ $a->title }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $a->created_at->translatedFormat('d F Y') }}</p>
                            <p class="mt-2 text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line break-words">{{ $a->body }}</p>
                            @if($a->file_path)
                                <a href="{{ $a->file_url }}" target="_blank" rel="noopener" class="btn-glass glass-panel text-sm mt-3 inline-block break-all">{{ $a->file_name }}</a>
                            @endif
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <x-forgot-checkout-banner />

        {{-- Status hari ini + aksi berikutnya --}}
        <section aria-label="Status hari ini" class="glass-panel liquid-card rounded-3xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Hari ini, {{ now()->translatedFormat('l d F Y') }}</p>
                @if($ongoing)
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Sedang kunjungan</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ $ongoing->place_label }}</p>
                @elseif($todayLeave && ! $in)
                    <p class="text-xl font-semibold text-slate-800 dark:text-white mt-1">Izin / cuti: {{ $todayLeave->typeLabel() }}</p>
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
                @if($ongoing)
                    <a href="{{ route('karyawan.visits.check-out', $ongoing) }}" class="btn-primary">Check-out kunjungan</a>
                    <a href="{{ route('karyawan.visits.close', $ongoing) }}" class="btn-glass glass-panel">Lupa check-out?</a>
                @elseif($in && ! $out)
                    <a href="{{ route('karyawan.visits.create') }}" class="btn-primary">Mulai kunjungan</a>
                    <a href="{{ route('karyawan.attendance.check-out') }}" class="btn-glass glass-panel">Selesai kerja</a>
                @elseif(! $in && ! $todayLeave)
                    <a href="{{ route('karyawan.attendance.check-in') }}" class="btn-primary">Mulai kerja sekarang</a>
                @endif
            </div>
        </section>

        {{-- Ringkasan --}}
        <section aria-label="Ringkasan" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            <article class="glass-panel liquid-card glass-card-hover rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Hadir bulan ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $stats['days'] }} <span class="text-base font-normal text-slate-500">hari</span></p>
            </article>
            <a href="{{ route('karyawan.visits.index') }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Kunjungan hari ini</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $stats['visits_today'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $stats['visits_month'] }} bulan ini</p>
            </a>
            <a href="{{ route('karyawan.cuti.index') }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Sisa cuti {{ now()->year }}</p>
                @forelse($balances as $b)
                    <p class="text-sm text-slate-800 dark:text-white mt-1.5">{{ $b->type->name }}: <span class="font-semibold">{{ $b->remaining === null ? 'tanpa batas' : $b->remaining . ' hari' }}</span></p>
                @empty
                    <p class="text-sm text-slate-500 mt-1.5">Belum ada jenis cuti.</p>
                @endforelse
            </a>
            <a href="{{ route('karyawan.cuti.index') }}" class="glass-panel liquid-card glass-card-hover rounded-3xl p-5 block">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Pengajuan menunggu</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $stats['pending'] }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">izin + cuti</p>
            </a>
        </section>

        {{-- Riwayat --}}
        <section aria-label="Riwayat" class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Riwayat 7 hari terakhir</h3>
                <a href="{{ route('karyawan.attendance.history') }}" class="text-xs text-primary hover:underline">Lihat semua</a>
            </div>
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr><th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Masuk</th><th class="py-2 pr-4 font-medium">Pulang</th><th class="py-2 font-medium">Kunjungan</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($recent as $a)
                        <tr>
                            <td class="py-3 pr-4">{{ $a->date->translatedFormat('d M Y') }}</td>
                            <td class="py-3 pr-4">{{ $a->check_in ? \Carbon\Carbon::parse($a->check_in)->format('H:i') : '-' }}</td>
                            <td class="py-3 pr-4">{{ $a->check_out ? \Carbon\Carbon::parse($a->check_out)->format('H:i') : '-' }}</td>
                            <td class="py-3">{{ $visitsByDate[$a->date->toDateString()] ?? 0 }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-slate-500">Belum ada absensi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <x-kinerja :data="$kinerja" />
    </div>
</x-app-layout>
