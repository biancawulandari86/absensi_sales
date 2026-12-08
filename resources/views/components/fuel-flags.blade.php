@props(['flags'])
@foreach($flags as $f)
    @php
        $cls = match($f['level']) {
            'red' => 'bg-red-400/20 text-red-700 dark:text-red-300 border-red-400/30',
            'amber' => 'bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30',
            default => 'bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30',
        };
    @endphp
    <p class="rounded-2xl border px-3 py-2 text-xs {{ $cls }}">{{ $f['text'] }}</p>
@endforeach
