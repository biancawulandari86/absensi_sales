<x-app-layout>
    <x-slot name="header">Cuti Saya</x-slot>
    <div class="flex flex-wrap items-end justify-between gap-3 mb-4">
        <form method="GET" class="flex items-end gap-2">
            <label class="text-xs text-slate-500 dark:text-slate-400">Saldo tahun
                <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="glass-input w-28 mt-1">
            </label>
            <button type="submit" class="btn-glass glass-panel">Tampilkan</button>
        </form>
        <a href="{{ route('karyawan.cuti.create') }}" class="btn-primary">Ajukan cuti</a>
    </div>
    <x-cuti-balances :balances="$balances" />
    <h3 class="text-sm font-medium text-slate-700 dark:text-slate-200 mb-3">Riwayat pengajuan</h3>
    <x-cuti-table :leaves="$leaves" prefix="karyawan" :owner="true" />
    <div class="mt-6">{{ $leaves->links() }}</div>
</x-app-layout>
