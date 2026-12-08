<x-app-layout>
    <x-slot name="header">Kunjungan</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">

        {{-- Status + aksi --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            @if($ongoing)
                <p class="text-xs text-slate-500 dark:text-slate-400">Kunjungan berjalan</p>
                <p class="text-xl font-semibold text-slate-800 dark:text-white">{{ $ongoing->customer->label }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Mulai {{ $ongoing->check_in_at->format('H:i') }} &middot; {{ $ongoing->purpose_label }}</p>
                <a href="{{ route('karyawan.visits.check-out', $ongoing) }}" class="btn-primary mt-4">Check-out Kunjungan</a>
                <a href="{{ route('karyawan.visits.close', $ongoing) }}" class="btn-glass glass-panel mt-4">Lupa check-out? Tutup kunjungan</a>
            @elseif($canStart)
                <p class="text-sm text-slate-600 dark:text-slate-300">Siap kunjungan berikutnya.</p>
                <a href="{{ route('karyawan.visits.create') }}" class="btn-primary mt-4">Mulai Kunjungan</a>
            @elseif($isToday)
                <p class="text-sm text-slate-600 dark:text-slate-300">
                    @if(!$attendance || !$attendance->check_in)
                        Check-in kerja dulu untuk mulai kunjungan.
                    @else
                        Anda sudah check-out kerja hari ini.
                    @endif
                </p>
                @if(!$attendance || !$attendance->check_in)
                    <a href="{{ route('karyawan.attendance.check-in') }}" class="btn-primary mt-4">Check-in Kerja</a>
                @endif
            @endif
        </div>

        {{-- Filter tanggal --}}
        <form method="GET" class="glass-panel rounded-3xl p-4 flex flex-wrap items-end gap-3">
            <div>
                <label for="f-date" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Tanggal</label>
                <input id="f-date" type="date" name="date" value="{{ $date }}" class="glass-input">
            </div>
            <button type="submit" class="btn-primary">Tampilkan</button>
            @unless($isToday)
                <a href="{{ route('karyawan.visits.index') }}" class="btn-glass glass-panel">Hari ini</a>
            @endunless
        </form>

        {{-- Peta rute --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Rute {{ \Carbon\Carbon::parse($date)->translatedFormat('d M Y') }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">Jarak: <span id="route-distance" class="font-medium text-slate-700 dark:text-slate-200">{{ $route['distance_text'] }} (garis lurus)</span></p>
            </div>
            <x-route-map :route="$route" distance-id="route-distance" />
            <a href="{{ route('karyawan.visits.route-report', ['date' => $date]) }}" class="btn-glass glass-panel mt-4 text-sm">Laporan rute rinci (km + waktu per kunjungan)</a>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">A = check-in kerja, titik berikutnya = kunjungan sesuai urutan waktu. Pin oranye = di luar radius customer.</p>
        </div>

        {{-- Daftar --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Daftar kunjungan ({{ $visits->count() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Customer</th>
                            <th class="py-2 pr-4 font-medium">Waktu</th>
                            <th class="py-2 pr-4 font-medium">Tujuan</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                        @forelse($visits as $v)
                            <tr>
                                <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $v->customer->label }}</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                    {{ $v->check_in_at->format('H:i') }}{{ $v->check_out_at ? ' - ' . $v->check_out_at->format('H:i') : '' }}
                                    @if($v->duration_minutes)<span class="text-xs text-slate-500 dark:text-slate-400">({{ $v->duration_minutes }} m)</span>@endif
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $v->purpose_label }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    @if($v->isOngoing())
                                        <span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Berjalan</span>
                                    @else
                                        <span class="badge bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">Selesai</span>
                                    @endif
                                    @if($v->close_label)
                                        <span class="badge bg-rose-400/20 text-rose-700 dark:text-rose-300 border-rose-400/30">{{ $v->close_label }}</span>
                                    @endif
                                    @if($v->is_off_location)
                                        <span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Di luar lokasi</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route('karyawan.visits.show', $v) }}" class="act-btn act-view">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada kunjungan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
