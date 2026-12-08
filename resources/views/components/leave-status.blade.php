@props(['status'])
@php [$c, $t] = ['pending' => ['bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30', 'Menunggu'], 'approved' => ['bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30', 'Disetujui']][$status] ?? ['bg-red-400/20 text-red-700 dark:text-red-300 border-red-400/30', 'Ditolak']; @endphp
<span class="badge {{ $c }}">{{ $t }}</span>
