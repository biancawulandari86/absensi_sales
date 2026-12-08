@props(['leave'])
<div class="glass-panel liquid-card rounded-3xl p-6 space-y-5">
    <x-leave-status :status="$leave->status" />
    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        @foreach(array_filter([
            'Nama' => $leave->user->name,
            ($leave->isCuti() ? 'Jenis cuti' : 'Jenis izin') => $leave->typeLabel(),
            'Tanggal' => $leave->start_date->translatedFormat('d M Y') . ' - ' . $leave->end_date->translatedFormat('d M Y'),
            'Lama' => $leave->days . ' hari',
            'Diajukan' => $leave->created_at?->translatedFormat('d M Y H:i'),
            'Diproses oleh' => $leave->approver?->name,
            'Diproses pada' => $leave->approved_at?->translatedFormat('d M Y H:i'),
            'Alasan' => $leave->reason,
            'Catatan' => $leave->notes,
        ]) as $label => $value)
            <div>
                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</dt>
                <dd class="text-sm text-slate-800 dark:text-white break-words">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>
    <p class="text-sm text-slate-600 dark:text-slate-300">Gaji: {{ $leave->isPaid() ? 'tidak dipotong' : 'dipotong' }}{{ $leave->type === 'sick' && ! $leave->attachment ? ' (tanpa surat dokter)' : '' }}</p>
    @if($leave->attachment)
        <a href="{{ $leave->getAttachmentUrl() }}" target="_blank" rel="noopener" class="btn-glass glass-panel">Buka lampiran</a>
    @endif
    {{ $slot }}
</div>
