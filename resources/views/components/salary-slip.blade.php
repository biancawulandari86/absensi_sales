@props(['payroll', 'type' => 'gaji'])
@php
    $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
    $title = \App\Models\Payroll::SLIPS[$type] ?? 'Slip Gaji';
    $totalLabel = ['gaji' => 'Total gaji bulanan', 'operasional' => 'Total operasional', 'bonus' => 'Total bonus'][$type] ?? 'Total';
@endphp
<div class="glass-panel liquid-card rounded-3xl p-6 space-y-4 text-sm text-slate-700 dark:text-slate-200">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 tracking-wide">{{ $title }}</p>
            <h2 class="text-base font-medium text-slate-800 dark:text-white">{{ $payroll->user->name }}, {{ $payroll->getFormattedPeriod() }}</h2>
            <p class="text-xs text-slate-500">{{ $payroll->getRangeLabel() }}</p>
            @if($type !== 'bonus')
                <p class="text-xs text-slate-500">Masuk {{ $payroll->attendance_days }} hari, absen {{ $payroll->absent_days }} hari, hari kerja {{ $payroll->total_work_days }}</p>
            @endif
        </div>
        {{ $actions ?? '' }}
    </div>

    @if($type === 'gaji')
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">Pendapatan</h3>
            <div class="flex justify-between"><span>Gaji pokok</span><span>{{ $rp($payroll->base_salary) }}</span></div>
        </div>
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">Potongan</h3>
            <div class="flex justify-between"><span>Potongan absen</span><span>{{ $rp($payroll->leave_deduction) }}</span></div>
            <div class="flex justify-between"><span>BPJS Kesehatan</span><span>{{ $rp($payroll->bpjs_kesehatan) }}</span></div>
            <div class="flex justify-between"><span>BPJS Ketenagakerjaan</span><span>{{ $rp($payroll->bpjs_ketenagakerjaan) }}</span></div>
            <div class="flex justify-between"><span>PPh 21</span><span>{{ $rp($payroll->pph21) }}</span></div>
        </div>
    @elseif($type === 'operasional')
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">Rincian operasional</h3>
            @forelse($payroll->operational_items ?? [] as $item)
                <div class="flex justify-between gap-3">
                    <span>{{ $item['name'] }}<span class="block text-xs text-slate-500">{{ $payroll->operationalFormula($item) }}</span></span>
                    <span>{{ $rp($item['total']) }}</span>
                </div>
            @empty
                <p class="text-xs text-slate-500">Tidak ada biaya operasional.</p>
            @endforelse
        </div>
    @else
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">Pendapatan</h3>
            <div class="flex justify-between"><span>Bonus</span><span>{{ $rp($payroll->bonus) }}</span></div>
        </div>
    @endif

    <div class="flex justify-between border-t border-slate-300/40 dark:border-white/10 pt-4">
        <span class="font-medium">{{ $totalLabel }}</span>
        <span class="text-2xl font-semibold text-slate-800 dark:text-white">{{ $rp($payroll->slipTotal($type)) }}</span>
    </div>
</div>
