<x-app-layout>
    <x-slot name="header">Absensi Tim</x-slot>
    <div class="max-w-5xl mx-auto space-y-6">
        <form method="GET" class="glass-panel rounded-3xl p-4 flex items-end gap-3">
            <input type="date" name="date" value="{{ $date }}" class="glass-input">
            <button type="submit" class="btn-primary">Filter</button>
        </form>
        @php $byUser = $attendances->keyBy('user_id'); $key = \Carbon\Carbon::parse($date)->toDateString(); @endphp
        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr><th class="py-2 pr-4 font-medium">Sales</th><th class="py-2 pr-4 font-medium">Check in</th><th class="py-2 pr-4 font-medium">Check out</th><th class="py-2 pr-4 font-medium">Status</th><th></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($subordinates as $sub)
                        @php $a = $byUser->get($sub->id); @endphp
                        <tr>
                            <td class="py-3 pr-4">{{ $sub->name }}</td>
                            <td class="py-3 pr-4">{{ $a?->check_in ? \Carbon\Carbon::parse($a->check_in)->format('H:i') : '-' }}</td>
                            <td class="py-3 pr-4">{{ $a?->check_out ? \Carbon\Carbon::parse($a->check_out)->format('H:i') : '-' }}</td>
                            <td class="py-3 pr-4"><x-attendance-status :attendance="$a" :leave="$leaveMap[$sub->id][$key] ?? null" /></td>
                            <td class="py-3"><a href="{{ route('atasan.team-attendance.show', $sub) }}" class="act-btn act-view">Riwayat</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada sales di tim.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>
