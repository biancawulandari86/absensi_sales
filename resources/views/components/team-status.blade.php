@props(['rows', 'title' => 'Status sales hari ini', 'link' => null])
@php
    $badge = [
        'visit' => ['Sedang kunjungan', 'bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30'],
        'working' => ['Bekerja', 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30'],
        'none' => ['Belum mulai kerja', 'bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30'],
        'leave' => ['Izin / cuti', 'bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30'],
        'done' => ['Selesai', 'bg-indigo-400/20 text-indigo-700 dark:text-indigo-300 border-indigo-400/30'],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'glass-panel liquid-card rounded-3xl p-6']) }}>
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-base font-medium text-slate-800 dark:text-white">{{ $title }}</h3>
        @if($link)<a href="{{ $link }}" class="text-xs text-primary hover:underline">Lihat semua</a>@endif
    </div>
    <div class="space-y-1 max-h-[26rem] overflow-y-auto">
        @forelse($rows as $r)
            <div class="flex items-center justify-between gap-3 py-2.5 border-b border-slate-300/40 dark:border-white/10 last:border-0">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 shrink-0 rounded-full liquid-avatar text-white flex items-center justify-center text-sm font-medium">{{ strtoupper(substr($r->user->name, 0, 1)) }}</div>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-slate-800 dark:text-white truncate">{{ $r->user->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">
                            @if($r->detail) {{ $r->detail }}@if($r->check_in) · @endif @endif
                            @if($r->check_in) masuk {{ $r->check_in }} @endif
                        </p>
                    </div>
                </div>
                <span class="badge shrink-0 {{ $badge[$r->status][1] }}">{{ $badge[$r->status][0] }}</span>
            </div>
        @empty
            <p class="text-sm text-slate-500 dark:text-slate-400 py-8 text-center">Belum ada sales.</p>
        @endforelse
    </div>
</div>
