@php $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.'); @endphp
<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>
    <x-bbm-tabs />

    <form method="GET" class="glass-panel liquid-card rounded-3xl p-4 mb-4 grid grid-cols-2 lg:grid-cols-4 gap-3 items-end">
        <label class="block text-xs text-slate-500 dark:text-slate-400">Dari
            <input type="date" name="from" value="{{ $from }}" class="glass-input w-full mt-1">
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Sampai
            <input type="date" name="to" value="{{ $to }}" class="glass-input w-full mt-1">
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Pemakai
            <select name="user_id" class="glass-input w-full mt-1">
                <option value="">Semua</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </label>
        <button type="submit" class="btn-primary">Tampilkan</button>
    </form>

    <form method="POST" action="{{ route('admin.bbm.tolerance') }}" class="flex flex-wrap items-center gap-2 mb-6 text-xs text-slate-500 dark:text-slate-400">
        @csrf
        Toleransi selisih
        <input type="number" name="fuel_tolerance_pct" value="{{ $tolerance }}" min="0" max="100" step="1" class="glass-input w-24">
        %
        <button type="submit" class="btn-glass glass-panel">Simpan</button>
    </form>

    @if($errors->any())
        <div class="glass-panel liquid-card rounded-3xl p-4 mb-4 text-sm text-red-600 dark:text-red-300">{{ $errors->first() }}</div>
    @endif

    @if(! $tooLong && count($rows))
        <div class="flex flex-wrap gap-2 mb-4">
            <a href="{{ route('admin.bbm.audit.export', array_merge(request()->only('from', 'to', 'user_id'), ['format' => 'xlsx'])) }}" class="btn-glass glass-panel">Unduh Excel</a>
            <a href="{{ route('admin.bbm.audit.export', array_merge(request()->only('from', 'to', 'user_id'), ['format' => 'pdf'])) }}" class="btn-glass glass-panel">Unduh PDF</a>
        </div>
    @endif

    @if($tooLong)
        <div class="glass-panel liquid-card rounded-3xl p-6 text-sm text-amber-700 dark:text-amber-300">Rentang maksimal 92 hari. Persempit periode.</div>
    @else
        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Kendaraan</th><th class="py-2 pr-4 font-medium">Pemakai</th><th class="py-2 pr-4 font-medium">Klaim</th>
                        <th class="py-2 pr-4 font-medium">Total</th><th class="py-2 pr-4 font-medium">Km odometer</th><th class="py-2 pr-4 font-medium">Km GPS</th>
                        <th class="py-2 pr-4 font-medium">Liter wajar</th><th class="py-2 pr-4 font-medium">Liter nota</th><th class="py-2 font-medium">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($rows as $r)
                        @php $v = $r['vehicle']; @endphp
                        <tr class="align-top">
                            <td class="py-3 pr-4">{{ $v->plate }}<br><span class="text-xs text-slate-500 dark:text-slate-400">{{ $fmt($v->km_per_liter, 1) }} km/L</span></td>
                            <td class="py-3 pr-4">{{ $v->user?->name ?? '-' }}</td>
                            <td class="py-3 pr-4">{{ $r['claims'] }}</td>
                            <td class="py-3 pr-4">Rp {{ $fmt($r['total_amount']) }}</td>
                            <td class="py-3 pr-4">{{ $r['odo_km'] !== null ? $fmt($r['odo_km']) . ' km' : '-' }}</td>
                            <td class="py-3 pr-4">{{ $r['gps_km'] !== null ? $fmt($r['gps_km'], 1) . ' km' . ($r['gps_estimated'] ? ' (est.)' : '') : '-' }}</td>
                            <td class="py-3 pr-4">{{ $r['liters_expected'] !== null ? $fmt($r['liters_expected'], 2) . ' L' : '-' }}</td>
                            <td class="py-3 pr-4">{{ $r['liters_bought'] !== null ? $fmt($r['liters_bought'], 2) . ' L' : '-' }}@if($r['liters_diff_pct'] !== null)<br><span class="text-xs {{ abs($r['liters_diff_pct']) > $tolerance ? 'text-red-600 dark:text-red-300' : 'text-slate-500 dark:text-slate-400' }}">{{ $r['liters_diff_pct'] > 0 ? '+' : '' }}{{ $fmt($r['liters_diff_pct'], 1) }}%</span>@endif</td>
                            <td class="py-3 whitespace-normal min-w-[16rem]"><div class="space-y-1"><x-fuel-flags :flags="$r['flags']" /></div></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-6 text-center text-slate-500">Tidak ada klaim disetujui di periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Hanya klaim disetujui. Pembanding = klaim disetujui terakhir sebelum periode; tanpa itu klaim pertama jadi titik awal odometer. Km GPS = jarak jalan titik kerja + kunjungan (batas bawah).</p>
    @endif
</x-app-layout>
