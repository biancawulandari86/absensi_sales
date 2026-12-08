@php $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.'); @endphp
<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>
    <x-bbm-tabs />

    <form method="GET" class="glass-panel liquid-card rounded-3xl p-4 mb-4 grid grid-cols-2 lg:grid-cols-5 gap-3 items-end">
        <label class="block text-xs text-slate-500 dark:text-slate-400">Periode
            <select name="period" class="glass-input w-full mt-1">
                <option value="month" @selected($period === 'month')>Bulanan</option>
                <option value="week" @selected($period === 'week')>Mingguan</option>
            </select>
        </label>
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

    @if($errors->any())
        <div class="glass-panel liquid-card rounded-3xl p-4 mb-4 text-sm text-red-600 dark:text-red-300">{{ $errors->first() }}</div>
    @endif

    @if($tooLong)
        <div class="glass-panel liquid-card rounded-3xl p-6 text-sm text-amber-700 dark:text-amber-300">Rentang maksimal 366 hari. Persempit periode.</div>
    @else
        @if(count($rows))
            <div class="flex flex-wrap gap-2 mb-4">
                <a href="{{ route('admin.bbm.recap.export', array_merge(request()->only('period', 'from', 'to', 'user_id'), ['format' => 'xlsx'])) }}" class="btn-glass glass-panel">Unduh Excel</a>
                <a href="{{ route('admin.bbm.recap.export', array_merge(request()->only('period', 'from', 'to', 'user_id'), ['format' => 'pdf'])) }}" class="btn-glass glass-panel">Unduh PDF</a>
            </div>
        @endif

        <section class="grid grid-cols-1 sm:grid-cols-3 gap-5 mb-4">
            <article class="glass-panel liquid-card rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Total disetujui</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">Rp {{ $fmt($totals['total']) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $totals['claims'] }} klaim</p>
            </article>
            <article class="glass-panel liquid-card rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Total liter</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $fmt($totals['liters'], 2) }} L</p>
            </article>
            <article class="glass-panel liquid-card rounded-3xl p-5">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">Masih menunggu</p>
                <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">Rp {{ $fmt($totals['pending_total']) }}</p>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $totals['pending_claims'] }} klaim, belum masuk total</p>
            </article>
        </section>

        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Periode</th><th class="py-2 pr-4 font-medium">Nama</th><th class="py-2 pr-4 font-medium">Peran</th>
                        <th class="py-2 pr-4 font-medium">Klaim</th><th class="py-2 pr-4 font-medium">Liter</th><th class="py-2 pr-4 font-medium">Total</th><th class="py-2 font-medium">Menunggu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($rows as $r)
                        <tr>
                            <td class="py-3 pr-4">{{ $r['label'] }}</td>
                            <td class="py-3 pr-4">{{ $r['user'] }}</td>
                            <td class="py-3 pr-4">{{ $r['role'] }}</td>
                            <td class="py-3 pr-4">{{ $r['claims'] }}</td>
                            <td class="py-3 pr-4">{{ $fmt($r['liters'], 2) }} L</td>
                            <td class="py-3 pr-4">Rp {{ $fmt($r['total']) }}</td>
                            <td class="py-3">{{ $r['pending_claims'] ? $r['pending_claims'] . ' klaim · Rp ' . $fmt($r['pending_total']) : '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-500">Tidak ada klaim di periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Total hanya klaim disetujui. Klaim menunggu dihitung terpisah, klaim ditolak tidak dihitung. Dikelompokkan menurut tanggal di nota. Minggu = Senin sampai Minggu, bulan = bulan kalender.</p>
    @endif
</x-app-layout>
