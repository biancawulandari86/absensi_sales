<x-app-layout>
    <x-slot name="header">{{ $prefix === 'admin' ? 'Kunjungan' : 'Kunjungan Tim' }}</x-slot>

    <div class="max-w-6xl mx-auto space-y-6">

        <x-visit-tabs :prefix="$prefix" />

        {{-- Filter --}}
        <form method="GET" action="{{ url()->current() }}" class="glass-panel rounded-3xl p-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
                <div>
                    <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sales</label>
                    <select id="f-user" name="user_id" class="w-full glass-input">
                        <option value="">Semua sales</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((string) request('user_id') === (string) $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-customer" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Customer</label>
                    <select id="f-customer" name="customer_id" class="w-full glass-input">
                        <option value="">Semua customer</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}{{ $c->company ? ' (' . $c->company . ')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="f-from" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Dari</label>
                    <input id="f-from" type="date" name="from" value="{{ request('from') }}" class="w-full glass-input">
                </div>
                <div>
                    <label for="f-to" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sampai</label>
                    <input id="f-to" type="date" name="to" value="{{ request('to') }}" class="w-full glass-input">
                </div>
                <div>
                    <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
                    <select id="f-status" name="status" class="w-full glass-input">
                        <option value="">Semua</option>
                        <option value="ongoing" @selected(request('status') === 'ongoing')>Berjalan</option>
                        <option value="done" @selected(request('status') === 'done')>Selesai</option>
                    </select>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-3 mt-3">
                <label class="inline-flex items-center gap-2 text-sm text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="off" value="1" @checked(request('off')) class="rounded border-slate-400 text-primary focus:ring-primary/50">
                    Hanya di luar lokasi
                </label>
                <button type="submit" class="btn-primary">Filter</button>
                @if(request()->hasAny(['user_id', 'customer_id', 'date', 'from', 'to', 'status', 'off']))
                    <a href="{{ url()->current() }}" class="btn-glass glass-panel">Reset</a>
                @endif
                @if(request()->filled('user_id'))
                    <a href="{{ route($prefix . '.visits.sales-report', array_filter(['user_id' => request('user_id'), 'from' => request('date') ?: request('from'), 'to' => request('date') ?: request('to')])) }}" class="btn-glass glass-panel">Unduh PDF + peta</a>
                @endif
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-2">Isi Dari dan Sampai dengan tanggal yang sama untuk menampilkan peta (pilih satu sales = rute harian, semua sales = pin per sales).</p>
        </form>

        {{-- Rekap per sales (mengikuti filter) --}}
        @if(isset($summary) && $summary->isNotEmpty())
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Rekap per sales</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                                <th class="py-2 pr-4 font-medium">Sales</th>
                                <th class="py-2 pr-4 font-medium">Kunjungan</th>
                                <th class="py-2 pr-4 font-medium">Selesai</th>
                                <th class="py-2 pr-4 font-medium">Berjalan</th>
                                <th class="py-2 pr-4 font-medium">Dokter aktif</th>
                                <th class="py-2 pr-4 font-medium">Jam kerja</th>
                                <th class="py-2 pr-4 font-medium">Di luar lokasi</th>
                                <th class="py-2 pr-4 font-medium">Lupa check-out</th>
                                <th class="py-2 font-medium">Durasi kunjungan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                            @foreach($employees->whereIn('id', $summary->keys()) as $emp)
                                @php $r = $summary[$emp->id]; @endphp
                                <tr>
                                    <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $emp->name }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->total }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->done }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->ongoing }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->customers }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ intdiv((int) ($workMinutes[$emp->id] ?? 0), 60) }}j {{ (int) ($workMinutes[$emp->id] ?? 0) % 60 }}m</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->off_location }}</td>
                                    <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $r->forgot_checkout }}</td>
                                    <td class="py-3 text-slate-600 dark:text-slate-300">{{ intdiv((int) $r->minutes, 60) }}j {{ (int) $r->minutes % 60 }}m</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Rekap mengikuti filter di atas. Tanpa filter tanggal = semua periode.</p>
            </div>
        @endif

        {{-- Peta rute --}}
        @if($route)
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <div class="flex items-center justify-between mb-4">
                    @if(!empty($route['multi']))
                        <h3 class="text-base font-medium text-slate-800 dark:text-white">Peta semua sales {{ \Carbon\Carbon::parse(request('date'))->translatedFormat('d M Y') }} &middot; {{ $route['sales_count'] }} sales &middot; {{ $route['visit_count'] }} kunjungan</h3>
                    @else
                        <h3 class="text-base font-medium text-slate-800 dark:text-white">Rute {{ \Carbon\Carbon::parse(request('date'))->translatedFormat('d M Y') }} &middot; {{ $route['visit_count'] }} kunjungan</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jarak: <span id="route-distance" class="font-medium text-slate-700 dark:text-slate-200">{{ $route['distance_text'] }} (garis lurus)</span></p>
                    @endif
                </div>
                @if(!empty($route['multi']))
                    <x-route-map :route="$route" :road="false" size="gm-lg" />
                    <div class="flex flex-wrap gap-2 mt-4">
                        @forelse($route['legend'] as $l)
                            <a href="{{ request()->fullUrlWithQuery(['user_id' => $l['user_id']]) }}" class="btn-glass glass-panel text-xs inline-flex items-center gap-2">
                                <span class="inline-block w-3 h-3 rounded-full" style="background: {{ $l['color'] }}"></span>
                                {{ $l['name'] }} &middot; {{ $l['count'] }}{{ $l['off'] ? ' (' . $l['off'] . ' luar radius)' : '' }}
                            </a>
                        @empty
                            <p class="text-xs text-slate-500 dark:text-slate-400">Belum ada kunjungan di tanggal ini.</p>
                        @endforelse
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Warna pin = sales, angka = urutan kunjungan sales itu. Cincin merah = di luar radius customer. Klik nama sales untuk rute rincinya.</p>
                @else
                <x-route-map :route="$route" size="gm-lg" distance-id="route-distance" />
                <a href="{{ route($prefix . '.visits.route-report', ['user_id' => request('user_id'), 'date' => request('date')]) }}" class="btn-glass glass-panel mt-4 text-sm">Laporan rute rinci (km + waktu per kunjungan)</a>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">A = mulai kerja, lalu kunjungan sesuai urutan waktu. Pin oranye = di luar radius customer.</p>
                @endif
            </div>
        @endif

        {{-- Tabel --}}
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Tanggal</th>
                            <th class="py-2 pr-4 font-medium">Sales</th>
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
                                <td class="py-3 pr-4 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ $v->visit_date->translatedFormat('d M Y') }}</td>
                                <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $v->user->name }}</td>
                                <td class="py-3 pr-4 text-slate-800 dark:text-white">{{ $v->place_label }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap text-slate-600 dark:text-slate-300">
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
                                <td class="py-3 text-right"><a href="{{ route($prefix . '.visits.show', $v) }}" class="act-btn act-view">Lihat</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-6 text-center text-slate-500 dark:text-slate-400">Tidak ada kunjungan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $visits->links() }}</div>
        </div>
    </div>
</x-app-layout>
