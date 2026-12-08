@props(['rows'])
<div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
    <table class="w-full text-sm text-left whitespace-nowrap">
        <thead class="text-xs text-slate-500 dark:text-slate-400">
            <tr><th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Check-in</th><th class="py-2 pr-4 font-medium">Check-out</th><th class="py-2 pr-4 font-medium">Durasi</th><th class="py-2 font-medium">Status</th></tr>
        </thead>
        <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
            @forelse($rows as $row)
                @php $a = $row->attendance; @endphp
                <tr>
                    <td class="py-3 pr-4">{{ $row->date->translatedFormat('d M Y') }}</td>
                    @foreach(['check_in', 'check_out'] as $k)
                        <td class="py-3 pr-4">
                            {{ $a?->$k ? \Carbon\Carbon::parse($a->$k)->format('H:i') : '-' }}
                            @if($a?->{$k . '_photo'})
                                <a href="{{ Storage::disk('supabase')->url($a->{$k . '_photo'}) }}" target="_blank" rel="noopener" class="ml-1 text-xs text-primary hover:underline">Foto</a>
                            @endif
                        </td>
                    @endforeach
                    <td class="py-3 pr-4">{{ $a?->work_duration ? intdiv($a->work_duration, 60) . 'j ' . ($a->work_duration % 60) . 'm' : '-' }}</td>
                    <td class="py-3"><x-attendance-status :attendance="$a" :leave="$row->leave" /></td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-6 text-center text-slate-500">Belum ada data bulan ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
