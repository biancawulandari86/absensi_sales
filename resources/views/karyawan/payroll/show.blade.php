<x-app-layout>
    <x-slot name="header">Slip Gaji</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <div class="flex justify-between items-center">
            <a href="{{ route('karyawan.payrolls.index') }}" class="text-sm text-primary hover:underline">Kembali</a>
            <a href="{{ route('karyawan.payrolls.download', $payroll) }}" class="btn-primary">Unduh PDF</a>
        </div>
        <x-salary-slip :payroll="$payroll" />
    </div>
</x-app-layout>
