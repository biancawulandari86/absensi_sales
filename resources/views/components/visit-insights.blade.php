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
        {{-- Ranking kunjungan terbanyak: bar horizontal, terbanyak paling atas --}}
        @php
            $top = $i['ranking']->sortByDesc(fn ($r) => [$r->total, $r->done])->values()->take(10);
            $axisMax = max(1, (int) $i['max']);
            $step = max(1, (int) ceil($axisMax / 4));
            $axisEnd = (int) (ceil($axisMax / $step) * $step);
            $ticks = range(0, $axisEnd, $step);
        @endphp
        <div class="lg:col-span-7 glass-panel liquid-card rounded-3xl p-6 flex flex-col">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Kunjungan terbanyak per sales</h3>
                <a href="{{ route($prefix . '.visits.index', $range) }}" class="text-xs text-primary hover:underline">Semua kunjungan</a>
            </div>

            @if($top->isEmpty())
                <p class="text-sm text-slate-500 dark:text-slate-400 py-6 text-center">Belum ada sales.</p>
            @else
                <div class="flex-1 flex flex-col">
                    <div class="relative flex-1 flex flex-col justify-around gap-3 min-h-[12rem]">
                        {{-- garis bantu sumbu --}}
                        <div class="absolute inset-y-0 left-28 sm:left-36 right-2 pointer-events-none" aria-hidden="true">
                            @foreach($ticks as $t)
                                <span class="absolute inset-y-0 border-l border-dashed border-slate-400/25 dark:border-white/10" style="left: {{ $t / $axisEnd * 100 }}%"></span>
                            @endforeach
                        </div>

                        @foreach($top as $r)
                            @php
                                $pct = $r->total / $axisEnd * 100;
                                $detail = $r->done . ' selesai · ' . $r->customers . ' customer'
                                    . ($r->off_location ? ' · ' . $r->off_location . ' di luar lokasi' : '')
                                    . ($r->forgot_checkout ? ' · ' . $r->forgot_checkout . ' lupa check-out' : '');
                            @endphp
                            <a href="{{ route($prefix . '.visits.index', $range + ['user_id' => $r->user->id]) }}"
                               title="{{ $detail }}"
                               class="relative flex items-center gap-3 hover:opacity-80">
                                <span class="w-28 sm:w-36 shrink-0 text-sm text-slate-700 dark:text-slate-200 truncate">{{ $r->user->name }}</span>
                                <div class="relative flex-1 h-7">
                                    @if($r->total > 0)
                                        <div class="absolute inset-y-0 left-0 rounded-md bg-primary/85 dark:bg-primary" style="width: {{ max($pct, 1.5) }}%"></div>
                                    @endif
                                    <span class="absolute top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-800 dark:text-white whitespace-nowrap"
                                          style="left: calc({{ $r->total > 0 ? max($pct, 1.5) : 0 }}% + 8px)">{{ $r->total }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>

                    {{-- sumbu bawah --}}
                    <div class="relative h-5 mt-2 ml-28 sm:ml-36 mr-2 text-[11px] text-slate-500 dark:text-slate-400" aria-hidden="true">
                        @foreach($ticks as $t)
                            <span class="absolute -translate-x-1/2" style="left: {{ $t / $axisEnd * 100 }}%">{{ $t }}</span>
                        @endforeach
                    </div>
                </div>

                @if($i['ranking']->count() > $top->count())
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Menampilkan 10 teratas dari {{ $i['ranking']->count() }} sales.</p>
                @endif
            @endif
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
                           title="{{ $c['visits'] }} kunjungan oleh {{ $c['sales'] }} sales · {{ $c['checkins'] }}x mulai kerja"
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
