<x-app-layout>
    <x-slot name="header">Customer</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex gap-2 flex-1 min-w-[16rem]">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama / perusahaan / alamat" class="glass-input">
                <button type="submit" class="btn-primary">Cari</button>
                @if(request('q'))<a href="{{ route('karyawan.customers.index') }}" class="btn-glass glass-panel">Reset</a>@endif
            </form>
            <a href="{{ route('karyawan.customers.create') }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Customer
            </a>
        </div>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Customer</th>
                            <th class="py-2 pr-4 font-medium">PIC / Telepon</th>
                            <th class="py-2 pr-4 font-medium">Alamat</th>
                            <th class="py-2 pr-4 font-medium">Kunjungan</th>
                            <th class="py-2 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                        @forelse($customers as $c)
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="text-slate-800 dark:text-white">{{ $c->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $c->company }}</p>
                                    @unless($c->is_active)<span class="badge bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30">Nonaktif</span>@endunless
                                    @unless($c->hasCoordinates())<span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Tanpa titik</span>@endunless
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $c->pic_name }}<br><span class="text-xs">{{ $c->phone }}</span></td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 max-w-xs"><p class="truncate">{{ $c->full_address }}</p>@if($c->addresses_count)<span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">+{{ $c->addresses_count }} alamat lain</span>@endif</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $c->visits_count }}</td>
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-2">
                                        @if($c->is_active)
                                            @if($visitState === 'ok')
                                                <a href="{{ route('karyawan.visits.create', ['customer' => $c->id]) }}" class="act-btn act-view">Kunjungan</a>
                                            @elseif($visitState === 'need_checkin')
                                                <a href="{{ route('karyawan.attendance.check-in', ['customer' => $c->id]) }}" class="act-btn act-view opacity-60" title="Check-in kerja dulu, lalu langsung mulai kunjungan ke customer ini">Check-in dulu</a>
                                            @else
                                                <span class="act-btn act-view opacity-40 cursor-not-allowed" aria-disabled="true" title="Sudah check-out kerja hari ini">Kunjungan</span>
                                            @endif
                                        @endif
                                        <a href="{{ route('karyawan.customers.show', $c) }}" class="act-btn act-view">Lihat</a>
                                        @if($c->user_id === auth()->id() || $c->user_id === null)
                                            <a href="{{ route('karyawan.customers.edit', $c) }}" class="act-btn act-edit">Edit</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada customer.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $customers->links() }}</div>
        </div>
    </div>
</x-app-layout>
