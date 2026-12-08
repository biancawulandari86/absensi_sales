@props(['insight', 'prefix'])
@php
    $i = $insight;
    $isWeek = $i['period'] === 'week';
    $nav = fn (string $period, int $offset) => url()->current() . '?' . http_build_query(['period' => $period, 'offset' => $offset]);
    $heat = [
        0 => 'bg-slate-300/20 dark:bg-white/5 text-slate-500 dark:text-slate-400',
        1 => 'bg-primary/15 text-slate-800 dark:text-white',
        2 => 'bg-primary/30 text-slate-800 dark:text-white',
        3 => 'bg-primary/50 text-slate-900 dark:text-white',
        4 => 'bg-primary/75 text-white',
    ];
    $medal = [1 => 'from-amber-300/60 to-amber-500/40 border-amber-400/50', 2 => 'from-slate-200/60 to-slate-400/40 border-slate-400/50', 3 => 'from-orange-300/60 to-orange-600/30 border-orange-400/50'];
    $range = ['from' => $i['start']->toDateString(), 'to' => $i['end']->toDateString()];
@endphp

<section aria-label="Kunjungan sales" class="space-y-6">
    {{-- Filter periode --}}
    <div class="glass-panel rounded-3xl p-4 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-full border border-slate-400/30 dark:border-white/15 p-1 bg-slate-300/20 dark:bg-white/5">
            <a href="{{ $nav('week', 0) }}" class="px-4 py-1.5 rounded-full text-sm {{ $isWeek ? 'bg-primary text-white' : 'text-slate-600 dark:text-slate-300' }}">Minggu</a>
            <a href="{{ $nav('month', 0) }}" class="px-4 py-1.5 rounded-full text-sm {{ ! $isWeek ? 'bg-primary text-white' : 'text-slate-600 dark:text-slate-300' }}">Bulan</a>
        </div>
        <div class="flex items-center gap-2 ml-auto">
            <a href="{{ $nav($i['period'], $i['offset'] - 1) }}" class="btn-glass glass-panel" aria-label="Periode sebelumnya">&larr;</a>
            <span class="text-sm font-medium text-slate-800 dark:text-white min-w-[10rem] text-center">{{ $i['label'] }}</span>
            @if($i['offset'] < 0)
                <a href="{{ $nav($i['period'], $i['offset'] + 1) }}" class="btn-glass glass-panel" aria-label="Periode berikutnya">&rarr;</a>
                <a href="{{ $nav($i['period'], 0) }}" class="btn-glass glass-panel">{{ $isWeek ? 'Minggu ini' : 'Bulan ini' }}</a>
            @endif
        </div>
    </div>

    {{-- KPI kunjungan --}}
    <div class="grid grid-cols-2 xl:grid-cols-4 gap-5">
        <article class="glass-panel liquid-card rounded-3xl p-5">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total kunjungan</p>
            <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $i['totals']['visits'] }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $i['totals']['done'] }} selesai</p>
        </article>
        <article class="glass-panel liquid-card rounded-3xl p-5">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Sales aktif</p>
            <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $i['totals']['active_sales'] }}<span class="text-lg text-slate-500 dark:text-slate-400"> / {{ $i['totals']['team'] }}</span></p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">punya kunjungan</p>
        </article>
        <article class="glass-panel liquid-card rounded-3xl p-5">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Customer dikunjungi</p>
            <p class="text-3xl font-semibold text-slate-800 dark:text-white mt-1.5">{{ $i['totals']['customers'] }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">jumlah per sales dijumlah</p>
        </article>
        <article class="glass-panel liquid-card rounded-3xl p-5">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Di luar lokasi</p>
            <p class="text-3xl font-semibold {{ $i['totals']['off_location'] > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-slate-800 dark:text-white' }} mt-1.5">{{ $i['totals']['off_location'] }}</p>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">di luar radius customer</p>
        </article>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        {{-- Ranking kunjungan terbanyak --}}
        <div class="lg:col-span-7 glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Kunjungan terbanyak per sales</h3>
                <a href="{{ route($prefix . '.visits.index', $range) }}" class="text-xs text-primary hover:underline">Semua kunjungan</a>
            </div>
            <div class="space-y-4">
                @forelse($i['ranking'] as $idx => $r)
                    @php $pos = $idx + 1; @endphp
                    <a href="{{ route($prefix . '.visits.index', $range + ['user_id' => $r->user->id]) }}" class="block hover:opacity-80">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 shrink-0 rounded-full border flex items-center justify-center text-xs font-semibold text-slate-800 dark:text-white {{ $r->total > 0 && isset($medal[$pos]) ? 'bg-gradient-to-br ' . $medal[$pos] : 'bg-slate-300/20 dark:bg-white/5 border-slate-400/30 dark:border-white/15' }}">{{ $pos }}</span>
                            <div class="flex-1 min-w-0">
                                <div class="flex justify-between text-sm mb-1.5">
                                    <span class="text-slate-800 dark:text-white truncate">{{ $r->user->name }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-white shrink-0 ml-2">{{ $r->total }}</span>
                                </div>
                                <div class="w-full h-2.5 rounded-full bg-slate-300/60 dark:bg-slate-800/60 border border-slate-400/30 dark:border-white/15 overflow-hidden">
                                    <div class="h-full bg-primary rounded-full" style="width: {{ $r->total / $i['max'] * 100 }}%"></div>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $r->done }} selesai &middot; {{ $r->customers }} customer{{ $r->off_location ? ' · ' . $r->off_location . ' di luar lokasi' : '' }}{{ $r->forgot_checkout ? ' · ' . $r->forgot_checkout . ' lupa check-out' : '' }}</p>
                            </div>
                        </div>
                    </a>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400 py-6 text-center">Belum ada sales.</p>
                @endforelse
            </div>
        </div>

        {{-- Kalender 1 bulan --}}
        <div class="lg:col-span-5 glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Kalender {{ $i['calendar']['title'] }}</h3>
                <span class="text-xs text-slate-500 dark:text-slate-400">{{ $i['calendar']['total'] }} kunjungan</span>
            </div>
            <div class="grid grid-cols-7 gap-1.5 text-center text-xs text-slate-500 dark:text-slate-400 mb-1.5">
                @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)<span>{{ $d }}</span>@endforeach
            </div>
            <div class="grid grid-cols-7 gap-1.5">
                @foreach($i['calendar']['cells'] as $c)
                    @if($c === null)
                        <span></span>
                    @else
                        <a href="{{ route($prefix . '.visits.index', ['date' => $c['date']]) }}"
                           title="{{ $c['visits'] }} kunjungan oleh {{ $c['sales'] }} sales · {{ $c['checkins'] }} check-in kerja"
                           class="aspect-square rounded-xl flex flex-col items-center justify-center text-xs leading-tight transition hover:scale-105 {{ $heat[$c['level']] }} {{ $c['today'] ? 'ring-2 ring-primary' : '' }} {{ $c['future'] ? 'opacity-40' : '' }}">
                            <span class="font-medium">{{ $c['day'] }}</span>
                            @if($c['visits'] > 0)<span class="text-[10px] opacity-90">{{ $c['visits'] }}</span>@endif
                        </a>
                    @endif
                @endforeach
            </div>
            <div class="flex items-center gap-2 mt-4 text-xs text-slate-500 dark:text-slate-400">
                <span>Sedikit</span>
                @foreach([1, 2, 3, 4] as $l)<span class="w-4 h-4 rounded {{ $heat[$l] }}"></span>@endforeach
                <span>Banyak</span>
                <span class="ml-auto">Klik tanggal = lihat kunjungan</span>
            </div>
        </div>
    </div>
</section>
