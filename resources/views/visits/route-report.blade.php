@php
    use App\Services\DailyRouteReport as R;
    $isSelf = in_array($prefix, ['karyawan', 'atasan.saya'], true);
    $km = fn ($m) => $m === null ? '-' : \App\Support\Geo::format($m);
@endphp
<x-app-layout>
    <x-slot name="header">Laporan Rute Harian</x-slot>

    <div class="max-w-6xl mx-auto space-y-6">

        {{-- Filter --}}
        <form method="GET" class="glass-panel rounded-3xl p-4 flex flex-wrap items-end gap-3">
            @unless($isSelf)
                <div>
                    <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sales</label>
                    <select id="f-user" name="user_id" required class="glass-input">
                        <option value="">Pilih sales</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" @selected((string) request('user_id') === (string) $e->id)>{{ $e->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endunless
            <div>
                <label for="f-date" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Tanggal</label>
                <input id="f-date" type="date" name="date" value="{{ $date }}" class="glass-input">
            </div>
            <button type="submit" class="btn-primary">Tampilkan</button>
            @if($data && $data['rows'])
                <a href="{{ route($prefix . '.visits.route-report', array_filter(['user_id' => $sales->id, 'date' => $date, 'format' => 'pdf'])) }}" class="btn-glass glass-panel">Unduh PDF</a>
            @endif
            <a href="{{ route($prefix . '.visits.index', $isSelf ? ['date' => $date] : array_filter(['user_id' => $sales?->id, 'date' => $date])) }}" class="btn-glass glass-panel">Daftar kunjungan</a>
        </form>

        @if(! $data)
            <div class="glass-panel liquid-card rounded-3xl p-6 text-sm text-slate-600 dark:text-slate-300">Pilih sales dan tanggal untuk melihat laporan rute.</div>
        @elseif(! $data['rows'])
            <div class="glass-panel liquid-card rounded-3xl p-6 text-sm text-slate-600 dark:text-slate-300">
                Tidak ada data rute {{ $sales->name }} pada {{ \Carbon\Carbon::parse($date)->translatedFormat('d F Y') }}.
            </div>
        @else
            @php $t = $data['totals']; @endphp

            {{-- Ringkasan --}}
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $sales->name }} &middot; {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F Y') }}</p>
                <dl class="grid grid-cols-2 md:grid-cols-5 gap-4 mt-4 text-sm">
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Kunjungan</dt><dd class="text-lg font-semibold text-slate-800 dark:text-white">{{ $data['visit_count'] }}</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Total jarak jalan{{ $t['estimated'] ? ' (sebagian estimasi)' : '' }}</dt><dd class="text-lg font-semibold text-slate-800 dark:text-white">{{ $km($t['distance_m']) }}</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Waktu di lokasi customer</dt><dd class="text-lg font-semibold text-slate-800 dark:text-white">{{ R::minutesText($t['dwell_min']) }}</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Waktu perjalanan</dt><dd class="text-lg font-semibold text-slate-800 dark:text-white">{{ R::minutesText($t['travel_min']) }}</dd></div>
                    <div><dt class="text-xs text-slate-500 dark:text-slate-400">Total di lapangan</dt><dd class="text-lg font-semibold text-slate-800 dark:text-white">{{ R::minutesText($t['span_min']) }}</dd></div>
                </dl>
                @if($data['forced_count'])
                    <p class="mt-4 text-xs text-rose-700 dark:text-rose-300">{{ $data['forced_count'] }} kunjungan lupa check-out / ditutup otomatis: waktu di lokasi dan waktu tempuh dari/ke kunjungan itu tidak dihitung.</p>
                @endif
            </div>

            {{-- Peta --}}
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Peta rute</h3>
                <x-route-map :points="$data['map_points']" size="gm-lg" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">A = check-in kerja, B dst = kunjungan urut waktu, titik terakhir = check-out kerja. Pin oranye = di luar radius customer.</p>
            </div>

            {{-- Rincian --}}
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Rincian per titik</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-3 font-medium">Titik</th>
                                <th class="py-2 pr-3 font-medium">Lokasi</th>
                                <th class="py-2 pr-3 font-medium">Tiba</th>
                                <th class="py-2 pr-3 font-medium">Selesai</th>
                                <th class="py-2 pr-3 font-medium">Di lokasi</th>
                                <th class="py-2 pr-3 font-medium">Jarak dari titik sebelumnya</th>
                                <th class="py-2 pr-3 font-medium">Tempuh nyata</th>
                                <th class="py-2 font-medium">Est. mobil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                            @foreach($data['rows'] as $r)
                                <tr>
                                    <td class="py-3 pr-3 font-semibold text-slate-800 dark:text-white">{{ $r['label'] }}</td>
                                    <td class="py-3 pr-3 text-slate-800 dark:text-white">
                                        @if($r['visit_id'])
                                            <a href="{{ route($prefix . '.visits.show', $r['visit_id']) }}" class="text-primary hover:underline">{{ $r['title'] }}</a>
                                        @else
                                            {{ $r['title'] }}
                                        @endif
                                        @if($r['close_label'])<span class="badge bg-rose-400/20 text-rose-700 dark:text-rose-300 border-rose-400/30">{{ $r['close_label'] }}</span>@endif
                                        @if($r['type'] === 'off')<span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Di luar lokasi</span>@endif
                                        @if($r['ongoing'])<span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Berjalan</span>@endif
                                        @if($r['sub'])<p class="text-xs text-slate-500 dark:text-slate-400">{{ \Illuminate\Support\Str::limit($r['sub'], 70) }}</p>@endif
                                    </td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $r['arrive']->format('H:i') }}</td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $r['depart'] && $r['depart']->ne($r['arrive']) ? $r['depart']->format('H:i') : '-' }}</td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ R::minutesText($r['dwell_min']) }}</td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $km($r['leg_m']) }}{{ $r['leg_estimated'] ? ' (est.)' : '' }}</td>
                                    <td class="py-3 pr-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ R::minutesText($r['travel_min']) }}</td>
                                    <td class="py-3 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ R::minutesText($r['drive_min']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="font-semibold text-slate-800 dark:text-white border-t border-slate-300/60 dark:border-white/20">
                                <td class="py-3 pr-3" colspan="4">Total</td>
                                <td class="py-3 pr-3 whitespace-nowrap">{{ R::minutesText($t['dwell_min']) }}</td>
                                <td class="py-3 pr-3 whitespace-nowrap">{{ $km($t['distance_m']) }}</td>
                                <td class="py-3 pr-3 whitespace-nowrap">{{ R::minutesText($t['travel_min']) }}</td>
                                <td class="py-3 whitespace-nowrap">{{ R::minutesText($t['drive_min']) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                    Jarak = jarak jalan dari layanan OSRM; "(est.)" = OSRM tidak tersedia, dipakai garis lurus &times; {{ config('services.osrm.fallback_factor') }}.
                    Tempuh nyata = jam selesai titik sebelumnya sampai jam tiba (termasuk istirahat/jeda). Est. mobil = lama berkendara menurut OSRM, tanpa macet.
                </p>
            </div>
        @endif
    </div>
</x-app-layout>
