<x-app-layout>
    <x-slot name="header">Riwayat Absensi</x-slot>
    <div class="max-w-5xl mx-auto space-y-6">
        <a href="{{ route('atasan.team-attendance.index') }}" class="text-sm text-primary hover:underline">Kembali ke tim</a>
        <h2 class="text-base font-medium text-slate-800 dark:text-white">{{ $user->name }} ({{ $user->employee_id }})</h2>
        <form method="GET" class="glass-panel rounded-3xl p-4 flex items-end gap-3">
            <input type="month" name="month" value="{{ $month }}" class="glass-input">
            <button type="submit" class="btn-primary">Filter</button>
        </form>
        <x-recap-table :rows="$rows" />
    </div>
</x-app-layout>
