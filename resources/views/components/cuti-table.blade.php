@props(['leaves', 'prefix', 'owner' => false])
<div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
    <table class="w-full text-sm text-left whitespace-nowrap">
        <thead class="text-xs text-slate-500 dark:text-slate-400">
            <tr>
                @unless($owner)<th class="py-2 pr-4 font-medium">Nama</th>@endunless
                <th class="py-2 pr-4 font-medium">Jenis</th><th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Lama</th><th class="py-2 pr-4 font-medium">Status</th><th class="py-2 font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
            @forelse($leaves as $leave)
                <tr>
                    @unless($owner)<td class="py-3 pr-4">{{ $leave->user->name }}<span class="block text-xs text-slate-500">{{ $leave->user->employee_id }}</span></td>@endunless
                    <td class="py-3 pr-4">{{ $leave->typeLabel() }}</td>
                    <td class="py-3 pr-4">{{ $leave->start_date->translatedFormat('d M') }} - {{ $leave->end_date->translatedFormat('d M Y') }}</td>
                    <td class="py-3 pr-4">{{ $leave->days }} hari</td>
                    <td class="py-3 pr-4"><x-leave-status :status="$leave->status" /></td>
                    <td class="py-3">
                        <div class="flex gap-2">
                            <a href="{{ route($prefix . '.cuti.show', $leave) }}" class="act-btn act-view">Lihat</a>
                            @if($owner && $leave->isPending())
                                <form id="del-cuti-{{ $leave->id }}" action="{{ route('karyawan.cuti.destroy', $leave) }}" method="POST">
                                    @csrf @method('DELETE')
                                    <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-cuti-{{ $leave->id }}', 'Hapus cuti?', 'Pengajuan ini akan dihapus.')">Hapus</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada pengajuan cuti.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
