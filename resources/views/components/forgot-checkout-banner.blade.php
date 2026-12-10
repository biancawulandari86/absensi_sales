@php $forgotten = \App\Models\Attendance::forgottenFor(auth()->id()); @endphp
@if($forgotten->isNotEmpty())
    <section aria-label="Lupa selesai kerja" class="glass-panel liquid-card rounded-3xl p-5 border border-amber-400/40">
        <p class="text-sm font-medium text-amber-700 dark:text-amber-300">Kamu lupa selesai kerja</p>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Isi jam pulang dan alasan supaya absensi lengkap. Admin akan melihat tanda "pulang manual".</p>
        <div class="flex flex-wrap gap-2 mt-3">
            @foreach($forgotten as $f)
                <a href="{{ route(my_route_name('attendance.forgot'), $f) }}" class="btn-glass glass-panel">{{ $f->date->translatedFormat('d M Y') }} · isi jam selesai</a>
            @endforeach
        </div>
    </section>
@endif
