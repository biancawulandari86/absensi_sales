<x-app-layout>
    <x-slot name="header">Manajemen Payroll</x-slot>
    @php $rp = fn ($v) => number_format((float) $v, 0, ',', '.'); @endphp

    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    @php
        // Warna: kelas literal (Tailwind tidak bisa baca nama kelas yang disusun dinamis)
        $tone = [
            'blue'    => ['icon' => 'from-blue-400/25 to-indigo-400/20 border-blue-400/35 text-blue-600 dark:text-blue-300',          'pill' => 'bg-blue-400/20 text-blue-700 dark:text-blue-300 border-blue-400/30',       'text' => 'text-blue-600 dark:text-blue-300'],
            'emerald' => ['icon' => 'from-emerald-400/25 to-teal-400/20 border-emerald-400/35 text-emerald-600 dark:text-emerald-300', 'pill' => 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30', 'text' => 'text-emerald-600 dark:text-emerald-300'],
            'amber'   => ['icon' => 'from-amber-400/25 to-orange-400/20 border-amber-400/35 text-amber-600 dark:text-amber-300',     'pill' => 'bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30',   'text' => 'text-amber-600 dark:text-amber-300'],
            'rose'    => ['icon' => 'from-rose-400/25 to-red-400/20 border-rose-400/35 text-rose-600 dark:text-rose-300',             'pill' => 'bg-rose-400/20 text-rose-700 dark:text-rose-300 border-rose-400/30',       'text' => 'text-rose-600 dark:text-rose-300'],
            'violet'  => ['icon' => 'from-violet-400/25 to-indigo-400/20 border-violet-400/35 text-violet-600 dark:text-violet-300', 'pill' => 'bg-violet-400/20 text-violet-700 dark:text-violet-300 border-violet-400/30', 'text' => 'text-violet-600 dark:text-violet-300'],
        ];
        $icons = [
            'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M17 11a3 3 0 1 0 0-6M18.5 14.3c2 .6 3.5 2.4 3.5 5.2"/>',
            'case'     => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>',
            'cash'     => '<rect x="3" y="6" width="18" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/>',
            'plus'     => '<path d="M12 5v14M5 12h14"/>',
            'sum'      => '<path d="M18 5H6l6 7-6 7h12"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
            'pin'      => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
            'minus'    => '<path d="M5 12h14"/>',
            'shield'   => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/>',
            'check'    => '<path d="M5 13l4 4L19 7"/>',
        ];
        $kpis = [
            ['Total Sales',             number_format($stats['sales']),                    $periodLabel,       'blue',    'users',    false],
            ['Total Biaya Operasional', 'Rp ' . $rp($stats['operasional']),                'Operasional',      'emerald', 'case',     false],
            ['Total Gaji Bulanan',      'Rp ' . $rp($stats['gaji']),                       'Bulanan',          'blue',    'cash',     false],
            ['Total Bonus',             'Rp ' . $rp($stats['bonus']),                      'Bonus',            'amber',   'plus',     false],
            ['Total Keseluruhan',       'Rp ' . $rp($stats['bruto']),                      'Sebelum potongan', 'violet',  'sum',      false],
            ['Rata-rata Hari Hadir',    number_format($stats['avg_hadir'], 1, ',', '.'),   'Hari / Sales',     'emerald', 'calendar', false],
            ['Total Kunjungan',         number_format($stats['kunjungan']),                'Semua sales',      'blue',    'pin',      false],
            ['Potongan Absen',          'Rp ' . $rp($stats['absen']),                      'Potongan',         'rose',    'minus',    false],
            ['BPJS Kesehatan',          'Rp ' . $rp($stats['bpjs_kes']),                   'Potongan',         'rose',    'shield',   false],
            ['BPJS Ketenagakerjaan',    'Rp ' . $rp($stats['bpjs_tk']),                    'Potongan',         'rose',    'shield',   false],
            ['PPh 21',                  'Rp ' . $rp($stats['pph21']),                      'Potongan',         'rose',    'minus',    false],
            ['Total Gaji Bersih',       'Rp ' . $rp($stats['bersih']),                     'Setelah potongan', 'violet',  'check',    false],
        ];
    @endphp

    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4 mb-6">
        @foreach($kpis as [$label, $value, $pill, $color, $icon, $wide])
            <div class="glass-panel liquid-card rounded-3xl p-5 {{ $wide ? 'col-span-2 md:col-span-1' : '' }}">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400 leading-snug">{{ $label }}</p>
                    <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-xl bg-gradient-to-br border {{ $tone[$color]['icon'] }}">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icons[$icon] !!}</svg>
                    </span>
                </div>
                <p class="text-xl font-semibold tabular-nums mt-2 {{ $tone[$color]['text'] }}">{{ $value }}</p>
                <span class="inline-block mt-2 rounded-full px-2 py-0.5 text-xs border {{ $tone[$color]['pill'] }}">{{ $pill }}</span>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route('admin.payrolls.index') }}" class="glass-panel rounded-3xl p-4 mb-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-2">
                <label for="f-q" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Cari</label>
                <input id="f-q" type="search" name="q" value="{{ request('q') }}" placeholder="Nama atau NIK" class="w-full glass-input">
            </div>
            <div>
                <label for="f-period" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Periode</label>
                <input id="f-period" type="month" name="period" value="{{ $period }}" class="w-full glass-input">
            </div>
            <div>
                <label for="f-role" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Role</label>
                <select id="f-role" name="role" class="w-full glass-input">
                    <option value="">Semua</option>
                    <option value="karyawan" @selected(request('role') === 'karyawan')>Sales</option>
                    <option value="atasan" @selected(request('role') === 'atasan')>Koordinator</option>
                </select>
            </div>
            <div>
                <label for="f-sort" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Urutkan</label>
                <select id="f-sort" name="sort" class="w-full glass-input">
                    <option value="name" @selected(request('sort', 'name') === 'name')>Nama A-Z</option>
                    <option value="total_desc" @selected(request('sort') === 'total_desc')>Gaji bersih tertinggi</option>
                    <option value="total_asc" @selected(request('sort') === 'total_asc')>Gaji bersih terendah</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if(request()->hasAny(['q', 'role', 'sort']))<a href="{{ route('admin.payrolls.index', ['period' => $period]) }}" class="btn-glass">Reset</a>@endif
            </div>
        </div>
    </form>

    <div class="flex justify-end mb-4">
        <button type="button" class="btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'generate-payroll')">Buat Payroll</button>
    </div>

    <div class="glass-panel rounded-3xl p-3 pay-wrap" x-data>
        <table class="pay-table w-full text-left">
            <thead class="text-xs uppercase tracking-wide text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Nama</th>
                    <th class="py-2 pr-4 font-medium text-center">Hadir</th>
                    <th class="py-2 pr-4 font-medium text-right">Kunjungan</th>
                    <th class="py-2 pr-4 font-medium text-right text-emerald-600 dark:text-emerald-300">Opera&shy;sional</th>
                    <th class="py-2 pr-4 font-medium text-right text-blue-600 dark:text-blue-300">Gaji Bulanan</th>
                    <th class="py-2 pr-4 font-medium text-right text-amber-600 dark:text-amber-300">Bonus</th>
                    <th class="py-2 pr-4 font-medium text-right text-violet-600 dark:text-violet-300">Total Gaji</th>
                    <th class="py-2 pr-4 font-medium text-right text-rose-600 dark:text-rose-300">Pot. Absen</th>
                    <th class="py-2 pr-4 font-medium text-right text-rose-600 dark:text-rose-300">BPJS Kes</th>
                    <th class="py-2 pr-4 font-medium text-right text-rose-600 dark:text-rose-300">BPJS TK</th>
                    <th class="py-2 pr-4 font-medium text-right text-rose-600 dark:text-rose-300">PPh 21</th>
                    <th class="py-2 pr-4 font-medium text-right text-rose-600 dark:text-rose-300">Total Pot.</th>
                    <th class="py-2 pr-4 font-medium text-right text-indigo-600 dark:text-indigo-300">Gaji Bersih</th>
                    <th class="py-2 font-medium">Slip</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200 tabular-nums">
                @forelse($payrolls as $payroll)
                    @php $dash = fn ($v) => (float) $v > 0 ? $rp($v) : '–'; @endphp
                    <tr>
                        <td class="py-3 pr-4">
                            <a href="{{ route('admin.payrolls.show', $payroll) }}" class="flex items-center gap-3 group" title="Lihat rincian slip">
                                <span class="liquid-avatar w-9 h-9 rounded-xl flex items-center justify-center text-sm font-medium text-white shrink-0">{{ mb_strtoupper(mb_substr($payroll->user->name, 0, 1)) }}</span>
                                <span>
                                    <span class="block font-medium text-slate-800 dark:text-white group-hover:underline">{{ $payroll->user->name }}</span>
                                    <span class="block text-xs text-slate-500 dark:text-slate-400">{{ $payroll->user->employee_id }}</span>
                                </span>
                            </a>
                        </td>
                        <td data-label="Hadir" class="py-3 pr-4 text-center"><span class="inline-block rounded-full px-2 py-0.5 text-xs border bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30">{{ $payroll->attendance_days }}/{{ $payroll->total_work_days }}</span></td>
                        <td data-label="Kunjungan" class="py-3 pr-4 text-right">{{ $visitCounts[$payroll->user_id] ?? 0 }}</td>
                        <td data-label="Operasional" class="py-3 pr-4 text-right text-emerald-600 dark:text-emerald-300">{{ $rp($payroll->operational_allowance) }}</td>
                        <td data-label="Gaji Bulanan" class="py-3 pr-4 text-right text-blue-600 dark:text-blue-300">{{ $rp($payroll->base_salary) }}</td>
                        <td data-label="Bonus" class="py-3 pr-4 text-right text-amber-600 dark:text-amber-300">{{ $rp($payroll->bonus) }}</td>
                        <td data-label="Total Gaji" class="py-3 pr-4 text-right font-medium text-violet-600 dark:text-violet-300">{{ $rp($payroll->gross) }}</td>
                        <td data-label="Pot. Absen" class="py-3 pr-4 text-right text-rose-600 dark:text-rose-300" title="{{ $payroll->absent_days }} hari absen">{{ $dash($payroll->leave_deduction) }}</td>
                        <td data-label="BPJS Kes" class="py-3 pr-4 text-right text-rose-600 dark:text-rose-300">{{ $dash($payroll->bpjs_kesehatan) }}</td>
                        <td data-label="BPJS TK" class="py-3 pr-4 text-right text-rose-600 dark:text-rose-300">{{ $dash($payroll->bpjs_ketenagakerjaan) }}</td>
                        <td data-label="PPh 21" class="py-3 pr-4 text-right text-rose-600 dark:text-rose-300">{{ $dash($payroll->pph21) }}</td>
                        <td data-label="Total Pot." class="py-3 pr-4 text-right font-medium text-rose-600 dark:text-rose-300">{{ $dash($payroll->total_deduction) }}</td>
                        <td data-label="Gaji Bersih" class="py-3 pr-4 text-right font-semibold text-indigo-600 dark:text-indigo-300">{{ $rp($payroll->total_salary) }}</td>
                        <td data-label="Slip" class="py-3">
                            <div class="pay-slip">
                                <button type="button" class="act-btn act-ok" x-on:click="$dispatch('preview-slip', { url: '{{ route('admin.payrolls.download', $payroll) }}', slip: 'operasional', name: @js($payroll->user->name) })">Operasional</button>
                                <button type="button" class="act-btn act-view" x-on:click="$dispatch('preview-slip', { url: '{{ route('admin.payrolls.download', $payroll) }}', slip: 'gaji', name: @js($payroll->user->name) })">Bulanan</button>
                                <button type="button" class="act-btn act-edit" x-on:click="$dispatch('preview-slip', { url: '{{ route('admin.payrolls.download', $payroll) }}', slip: 'bonus', name: @js($payroll->user->name) })">Bonus</button>
                                <button type="button" class="text-xs text-slate-500 dark:text-slate-400 hover:underline" x-on:click="$dispatch('preview-slip', { url: '{{ route('admin.payrolls.download', $payroll) }}', slip: '', name: @js($payroll->user->name) })">Semua</button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="14" class="py-6 text-center text-slate-500">Tidak ada payroll untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-4">Angka dalam Rupiah. Total Gaji = gaji bulanan + biaya operasional + bonus. Gaji Bersih = Total Gaji &minus; total potongan (absen + BPJS + PPh 21). Total Kunjungan = semua kunjungan sales di rentang periode payroll. Klik nama untuk rincian + koreksi slip.</p>
    </div>
    <div class="mt-6">{{ $payrolls->links() }}</div>

    <x-modal name="preview-slip" maxWidth="2xl">
        <div class="p-4" x-data="{ url: '', slip: '', name: '' }"
             x-on:preview-slip.window="url = $event.detail.url; slip = $event.detail.slip; name = $event.detail.name; $dispatch('open-modal', 'preview-slip')">
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Preview slip &middot; <span x-text="name"></span></h3>
            <iframe title="Preview slip" class="w-full rounded-xl bg-white" style="height: 65vh" x-bind:src="show && url ? url + '?preview=1&slip=' + slip : 'about:blank'"></iframe>
            <div class="flex justify-end gap-3 mt-3">
                <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Tutup</button>
                <a class="btn-primary" x-bind:href="url + '?slip=' + slip">Unduh PDF</a>
            </div>
        </div>
    </x-modal>

    <x-modal name="generate-payroll" maxWidth="md">
        <form action="{{ route('admin.payrolls.generate') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <h3 class="text-base font-medium text-slate-800 dark:text-white">Buat Payroll</h3>
            <label class="block text-xs text-slate-500 dark:text-slate-400">Periode
                <input type="month" name="period" value="{{ $period }}" required class="glass-input w-full mt-1">
            </label>
            <p class="text-xs text-slate-500 dark:text-slate-400">Semua sales dan koordinator. Generate ulang menimpa koreksi slip.</p>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                <button type="submit" class="btn-primary">Buat</button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
