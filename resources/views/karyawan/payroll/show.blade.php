<x-app-layout>
    <x-slot name="header">Slip Gaji</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="flex justify-between items-center">
            <a href="{{ route('karyawan.payrolls.index') }}" class="text-sm text-primary hover:underline">Kembali</a>
            <a href="{{ route('karyawan.payrolls.download', $payroll) }}" class="btn-primary">Unduh semua (3 slip)</a>
        </div>
        @foreach(\App\Models\Payroll::SLIPS as $type => $label)
            <x-salary-slip :payroll="$payroll" :type="$type">
                <x-slot name="actions">
                    <a href="{{ route('karyawan.payrolls.download', $payroll) }}?slip={{ $type }}" class="btn-glass glass-panel">Unduh PDF</a>
                </x-slot>
            </x-salary-slip>
        @endforeach
        <div class="glass-panel liquid-card rounded-3xl p-5 flex justify-between items-center text-sm text-slate-700 dark:text-slate-200">
            <span class="font-medium">Total diterima (3 slip)</span>
            <span class="text-xl font-semibold text-slate-800 dark:text-white">Rp {{ number_format((float) $payroll->total_salary, 0, ',', '.') }}</span>
        </div>
    </div>
</x-app-layout>
