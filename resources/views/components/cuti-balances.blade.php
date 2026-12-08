@props(['balances'])
{{-- Kartu saldo cuti per jenis. $balances = LeaveBalanceService::summary() --}}
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
    @forelse($balances as $row)
        @php $pct = $row->quota ? min(100, round(($row->used + $row->pending) / $row->quota * 100)) : 0; @endphp
        <div class="glass-panel liquid-card rounded-3xl p-5">
            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $row->type->name }}</p>
            <p class="text-2xl font-semibold text-slate-800 dark:text-white mt-1">
                @if($row->remaining === null) Tanpa batas @else {{ $row->remaining }} <span class="text-sm font-normal text-slate-500">hari sisa</span> @endif
            </p>
            @if($row->quota !== null)
                <div class="h-1.5 rounded-full bg-slate-300/40 dark:bg-white/10 mt-3 overflow-hidden"><div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div></div>
            @endif
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">
                Kuota {{ $row->quota === null ? 'tanpa batas' : $row->quota . ' hari' }} · terpakai {{ $row->used }} · menunggu {{ $row->pending }}
            </p>
        </div>
    @empty
        <p class="text-sm text-slate-500">Belum ada jenis cuti aktif.</p>
    @endforelse
</div>
