<x-app-layout>
    <x-slot name="header">Slip Gaji</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="flex justify-between items-center">
            <a href="{{ route('admin.payrolls.index') }}" class="text-sm text-primary hover:underline">Kembali</a>
            <a href="{{ route('admin.payrolls.download', $payroll) }}" class="btn-primary">Unduh PDF</a>
        </div>
        <x-salary-slip :payroll="$payroll" />
        <form method="POST" action="{{ route('admin.payrolls.update', $payroll) }}" class="glass-panel rounded-3xl p-6 grid grid-cols-1 sm:grid-cols-3 gap-3 items-end">
            @csrf @method('PUT')
            <label class="text-xs text-slate-500">Bonus bulan ini
                <input type="number" name="bonus" value="{{ (float) $payroll->bonus }}" min="0" step="any" required class="glass-input w-full mt-1">
            </label>
            <label class="text-xs text-slate-500">Hari absen
                <input type="number" name="absent_days" value="{{ $payroll->absent_days }}" min="0" max="31" required class="glass-input w-full mt-1">
            </label>
            <button type="submit" class="btn-primary">Simpan koreksi</button>
        </form>
    </div>
</x-app-layout>
