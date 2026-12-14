<x-app-layout>
    <x-slot name="header">Kunjungan</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">

        {{-- Aksi (hanya tampil bila ada kunjungan berjalan / siap mulai) --}}
        @if($ongoing || $canStart)
            <div class="glass-panel liquid-card rounded-3xl p-6">
                @if($ongoing)
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kunjungan berjalan</p>
                    <p class="text-xl font-semibold text-slate-800 dark:text-white">{{ $ongoing->place_label }}</p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Mulai {{ $ongoing->check_in_at->format('H:i') }} &middot; {{ $ongoing->purpose_label }}</p>
                    <a href="{{ route(my_route_name('visits.check-out'), $ongoing) }}" class="btn-primary mt-4">Check-out Kunjungan</a>
                    <a href="{{ route(my_route_name('visits.close'), $ongoing) }}" class="btn-glass glass-panel mt-4">Lupa check-out? Tutup kunjungan</a>
                @else
                    <p class="text-sm text-slate-600 dark:text-slate-300">Siap kunjungan berikutnya.</p>
                    <a href="{{ route(my_route_name('visits.create')) }}" class="btn-primary mt-4">Mulai Kunjungan</a>
                @endif
            </div>
        @endif

        {{-- Filter --}}
        <form method="GET" class="glass-panel rounded-3xl p-4 space-y-3">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                <div>
                    <label for="f-from" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Dari tanggal</label>
                    <input id="f-from" type="date" name="from" value="{{ $from }}" class="w-full glass-input">
                </div>
                <div>
                    <label for="f-to" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sampai tanggal</label>
                    <input id="f-to" type="date" name="to" value="{{ $to }}" class="w-full glass-input">
                </div>
                <div>
                    <label for="f-customer" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Customer</label>
                    <select id="f-customer" name="customer_id" class="w-full glass-input">
                        <option value="">Semua customer</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-purpose" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Tujuan</label>
                    <select id="f-purpose" name="purpose" class="w-full glass-input">
                        <option value="">Semua tujuan</option>
                        @foreach(\App\Models\Visit::PURPOSES as $val => $text)
                            <option value="{{ $val }}" @selected(request('purpose') === $val)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
                    <select id="f-status" name="status" class="w-full glass-input">
                        <option value="">Semua status</option>
                        <option value="ongoing" @selected(request('status') === 'ongoing')>Berjalan</option>
                        <option value="done" @selected(request('status') === 'done')>Selesai</option>
                    </select>
                </div>
                <div>
                    <label for="f-flag" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Catatan</label>
                    <select id="f-flag" name="flag" class="w-full glass-input">
                        <option value="">Semua</option>
                        <option value="off" @selected(request('flag') === 'off')>Di luar lokasi</option>
                        <option value="forgot" @selected(request('flag') === 'forgot')>Lupa check-out</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn-primary">Tampilkan</button>
                <a href="{{ route(my_route_name('visits.index'), ['from' => $today, 'to' => $today]) }}" class="btn-glass glass-panel text-sm">Hari ini</a>
                <a href="{{ route(my_route_name('visits.index'), ['from' => now()->subDays(6)->toDateString(), 'to' => $today]) }}" class="btn-glass glass-panel text-sm">7 hari</a>
                <a href="{{ route(my_route_name('visits.index'), ['from' => now()->startOfMonth()->toDateString(), 'to' => $today]) }}" class="btn-glass glass-panel text-sm">Bulan ini</a>
                @if($filtered)
                    <a href="{{ route(my_route_name('visits.index')) }}" class="btn-glass glass-panel text-sm">Reset</a>
                @endif
                <a href="{{ route(my_route_name('visits.sales-report'), ['from' => $from, 'to' => $to]) }}" class="btn-glass glass-panel text-sm">Unduh PDF + peta</a>
            </div>
        </form>

        {{-- Peta --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-center justify-between mb-4">
                @if($single)
                    <h3 class="text-base font-medium text-slate-800 dark:text-white">Rute {{ \Carbon\Carbon::parse($from)->translatedFormat('d M Y') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Jarak: <span id="route-distance" class="font-medium text-slate-700 dark:text-slate-200">{{ $route['distance_text'] }} (garis lurus)</span></p>
                @else
                    <h3 class="text-base font-medium text-slate-800 dark:text-white">Peta kunjungan {{ \Carbon\Carbon::parse($from)->translatedFormat('d M Y') }} - {{ \Carbon\Carbon::parse($to)->translatedFormat('d M Y') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $route['visit_count'] }} titik</p>
                @endif
            </div>
            @if($single)
                <x-route-map :route="$route" distance-id="route-distance" />
                <a href="{{ route(my_route_name('visits.route-report'), ['date' => $from]) }}" class="btn-glass glass-panel mt-4 text-sm">Laporan rute rinci (km + waktu per kunjungan)</a>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">A = mulai kerja, titik berikutnya = kunjungan sesuai urutan waktu. Pin oranye = di luar radius customer.</p>
            @else
                <x-route-map :route="$route" :road="false" :line="false" />
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Angka = urutan waktu kunjungan (sesuai filter, maks 300 titik). Pin merah = di luar radius customer. Pilih satu hari untuk rute + laporan rinci.</p>
            @endif
        </div>

        {{-- Daftar --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Daftar kunjungan ({{ $visits->total() }})</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Tanggal</th>
                            <th class="py-2 pr-4 font-medium">Customer</th>
                            <th class="py-2 pr-4 font-medium">Waktu</th>
                            <th class="py-2 pr-4 font-medium">Tujuan</th>
                            <th class="py-2 pr-4 font-medium">Status</th>
                            <th class="py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                        @forelse($visits as $v)
                            <tr>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 whitespace-nowrap">{{ $v->check_in_at->translatedFormat('d M Y') }}</td>
                                <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $v->place_label }}</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 whitespace-nowrap">
                                    {{ $v->check_in_at->format('H:i') }}{{ $v->check_out_at ? ' - ' . $v->check_out_at->format('H:i') : '' }}
                                    @if($v->duration_minutes)<span class="text-xs text-slate-500 dark:text-slate-400">({{ $v->duration_minutes }} m)</span>@endif
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $v->purpose_label }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    @if($v->isOngoing())
                                        <span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Berjalan</span>
                                    @else
                                        <span class="badge bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">Selesai</span>
                                    @endif
                                    @if($v->close_label)
                                        <span class="badge bg-rose-400/20 text-rose-700 dark:text-rose-300 border-rose-400/30">{{ $v->close_label }}</span>
                                    @endif
                                    @if($v->is_off_location)
                                        <span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Di luar lokasi</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right">
                                    <a href="{{ route(my_route_name('visits.show'), $v) }}" class="act-btn act-view">Lihat</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada kunjungan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $visits->links() }}</div>
        </div>
    </div>
</x-app-layout>
