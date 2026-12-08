@props(['payroll'])
@php $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.'); @endphp
<div class="glass-panel liquid-card rounded-3xl p-6 space-y-4 text-sm text-slate-700 dark:text-slate-200">
    <div>
        <h2 class="text-base font-medium text-slate-800 dark:text-white">{{ $payroll->user->name }}, {{ $payroll->getFormattedPeriod() }}</h2>
        <p class="text-xs text-slate-500">{{ $payroll->getRangeLabel() }}</p>
        <p class="text-xs text-slate-500">Masuk {{ $payroll->attendance_days }} hari, absen {{ $payroll->absent_days }} hari, hari kerja {{ $payroll->total_work_days }}</p>
    </div>
    @if($payroll->operational_items)
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">Rincian operasional</h3>
            @foreach($payroll->operational_items as $item)
                <div class="flex justify-between gap-3">
                    <span>{{ $item['name'] }}<span class="block text-xs text-slate-500">{{ $payroll->operationalFormula($item) }}</span></span>
                    <span>{{ $rp($item['total']) }}</span>
                </div>
            @endforeach
        </div>
    @endif
    @foreach([
        'Pendapatan' => ['Gaji pokok' => $payroll->base_salary, 'Total operasional' => $payroll->operational_allowance, 'Bonus' => $payroll->bonus],
        'Potongan' => ['Potongan absen' => $payroll->leave_deduction, 'BPJS Kesehatan' => $payroll->bpjs_kesehatan, 'BPJS Ketenagakerjaan' => $payroll->bpjs_ketenagakerjaan],
    ] as $title => $items)
        <div class="space-y-2">
            <h3 class="font-medium text-slate-800 dark:text-white">{{ $title }}</h3>
            @foreach($items as $label => $value)
                <div class="flex justify-between"><span>{{ $label }}</span><span>{{ $rp($value) }}</span></div>
            @endforeach
        </div>
    @endforeach
    <div class="flex justify-between border-t border-slate-300/40 dark:border-white/10 pt-4">
        <span class="font-medium">Total diterima</span>
        <span class="text-2xl font-semibold text-slate-800 dark:text-white">{{ $rp($payroll->total_salary) }}</span>
    </div>
</div>
