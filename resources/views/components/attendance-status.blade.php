@props(['attendance' => null, 'leave' => null])
@if($leave)
    <span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Izin: {{ $leave->typeLabel() }}</span>
@endif
@if($attendance)
    <span class="badge bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">Hadir</span>
@elseif(! $leave)
    <span class="badge bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30">Belum absen</span>
@endif
