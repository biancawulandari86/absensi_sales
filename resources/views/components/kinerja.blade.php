@props(['data'])
<div class="glass-panel rounded-3xl p-5">
    <div class="flex items-center justify-between gap-3">
        <h3 class="text-base font-semibold">Penilaian Kinerja</h3>
        <div class="flex items-center gap-2 text-sm">
            <a href="{{ request()->fullUrlWithQuery(['kpi' => $data['offset'] - 1]) }}" class="px-2" aria-label="Bulan sebelumnya">&lsaquo;</a>
            <span>{{ $data['label'] }}{{ $data['offset'] === 0 ? ' (berjalan)' : '' }}</span>
            @if ($data['offset'] < 0)
                <a href="{{ request()->fullUrlWithQuery(['kpi' => $data['offset'] + 1]) }}" class="px-2" aria-label="Bulan berikutnya">&rsaquo;</a>
            @endif
        </div>
    </div>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Target sebulan: {{ $data['targets']['hours'] }} jam, {{ $data['targets']['visits'] }} kunjungan, {{ $data['targets']['doctors'] }} dokter</p>

    <div class="mt-3 divide-y divide-slate-300/40 dark:divide-white/10">
        @forelse ($data['rows'] as $row)
            @php $tone = $row->score >= 70 ? 'success' : ($row->score >= 50 ? 'warning' : 'danger'); @endphp
            <div class="py-3">
                <div class="flex justify-between gap-3 text-sm font-medium">
                    <span class="truncate">{{ $row->user->name }}</span>
                    <span class="shrink-0 tone-{{ $tone }}">{{ $row->score }} &middot; {{ $row->grade }}</span>
                </div>
                <div class="mt-1 h-2 rounded-full bg-slate-300/40 dark:bg-white/10">
                    <div class="h-2 rounded-full bar-{{ $tone }}" style="width: {{ $row->score }}%"></div>
                </div>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $row->hours }} jam kerja &middot; {{ $row->visits }} kunjungan &middot; {{ $row->doctors }} dokter aktif &middot; kuis {{ $row->quiz ?? '-' }}</p>
            </div>
        @empty
            <p class="py-3 text-sm">Belum ada data.</p>
        @endforelse
    </div>
</div>
