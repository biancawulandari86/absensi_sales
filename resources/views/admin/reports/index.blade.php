<x-app-layout>
    <x-slot name="header">Laporan</x-slot>

    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    {{-- Tab jenis laporan (pola sama settings-tabs): ganti tab = reset filter jenis, tanggal ikut --}}
    <div class="flex flex-wrap gap-2 mb-6">
        @foreach(['attendance' => 'Absensi', 'leave' => 'Izin / Cuti'] as $key => $label)
            <a href="{{ route($routeBase . '.index', ['type' => $key, 'start_date' => $startDate->toDateString(), 'end_date' => $endDate->toDateString()]) }}"
               class="{{ $type === $key ? 'btn-primary' : 'btn-glass glass-panel' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ count($summary) }} gap-4 mb-6">
        @foreach($summary as $label => $value)
            <div class="glass-panel liquid-card rounded-3xl p-5">
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</p>
                <p class="text-2xl font-semibold text-slate-800 dark:text-white mt-1">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <form method="GET" action="{{ route($routeBase . '.index') }}" class="glass-panel rounded-3xl p-4 mb-6">
        <input type="hidden" name="type" value="{{ $type }}">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div class="lg:col-span-1">
                <label for="f-start" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Dari</label>
                <input id="f-start" type="date" name="start_date" value="{{ $startDate->toDateString() }}" class="w-full glass-input">
            </div>
            <div class="lg:col-span-1">
                <label for="f-end" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sampai</label>
                <input id="f-end" type="date" name="end_date" value="{{ $endDate->toDateString() }}" class="w-full glass-input">
            </div>
            <div class="lg:col-span-2">
                <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Karyawan</label>
                <select id="f-user" name="user_id" class="w-full glass-input">
                    <option value="">Semua karyawan</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected((string) request('user_id') === (string) $emp->id)>{{ $emp->name }}{{ $emp->employee_id ? ' (' . $emp->employee_id . ')' : '' }}</option>
                    @endforeach
                </select>
            </div>
            @if($type === 'leave')
                <div class="lg:col-span-1">
                    <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
                    <select id="f-status" name="status" class="w-full glass-input">
                        <option value="">Semua</option>
                        @foreach(['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $val => $text)
                            <option value="{{ $val }}" @selected(request('status') === $val)>{{ $text }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="flex items-center gap-2 {{ $type === 'leave' ? 'lg:col-span-1' : 'lg:col-span-2' }}">
                <button type="submit" class="btn-primary flex-1">Tampilkan</button>
                @if(request()->hasAny(['user_id', 'status', 'start_date', 'end_date']))
                    <a href="{{ route($routeBase . '.index', ['type' => $type]) }}" class="btn-glass">Reset</a>
                @endif
            </div>
        </div>
    </form>

    @php $exportRoute = $routeBase . ($type === 'leave' ? '.leave' : '.attendance'); @endphp
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <p class="text-sm text-slate-500 dark:text-slate-400">
            Periode {{ $startDate->translatedFormat('d M Y') }} - {{ $endDate->translatedFormat('d M Y') }}
        </p>
        <div class="flex gap-2">
            <a href="{{ route($exportRoute, $query + ['format' => 'pdf']) }}" class="btn-glass glass-panel">Download PDF</a>
            <a href="{{ route($exportRoute, $query + ['format' => 'excel']) }}" class="btn-primary">Download Excel</a>
        </div>
    </div>

    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                @if($type === 'attendance')
                    <tr>
                        <th class="py-2 pr-4 font-medium">Karyawan</th><th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Masuk</th><th class="py-2 pr-4 font-medium">Pulang</th><th class="py-2 font-medium">Status</th>
                    </tr>
                @else
                    <tr>
                        <th class="py-2 pr-4 font-medium">Karyawan</th><th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Jenis</th><th class="py-2 pr-4 font-medium">Hari</th><th class="py-2 pr-4 font-medium">Alasan</th><th class="py-2 pr-4 font-medium">Status</th><th class="py-2 font-medium">Approver</th>
                    </tr>
                @endif
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($rows as $row)
                    @if($type === 'attendance')
                        <tr>
                            <td class="py-3 pr-4">{{ $row->user->name }}<span class="block text-xs text-slate-500">{{ $row->user->employee_id }}</span></td>
                            <td class="py-3 pr-4">{{ $row->date->translatedFormat('d M Y') }}</td>
                            <td class="py-3 pr-4">{{ $row->check_in ? \Carbon\Carbon::parse($row->check_in)->format('H:i') : '-' }}</td>
                            <td class="py-3 pr-4">{{ $row->check_out ? \Carbon\Carbon::parse($row->check_out)->format('H:i') : '-' }}</td>
                            <td class="py-3">
                                <x-attendance-status :attendance="$row->check_in ? $row : null" :leave="$leaveMap[$row->user_id][$row->date->toDateString()] ?? null" />
                            </td>
                        </tr>
                    @else
                        <tr>
                            <td class="py-3 pr-4">{{ $row->user->name }}<span class="block text-xs text-slate-500">{{ $row->user->employee_id }}</span></td>
                            <td class="py-3 pr-4">{{ $row->start_date->translatedFormat('d M Y') }}{{ $row->end_date->ne($row->start_date) ? ' - ' . $row->end_date->translatedFormat('d M Y') : '' }}</td>
                            <td class="py-3 pr-4">{{ $row->typeLabel() }}</td>
                            <td class="py-3 pr-4">{{ $row->days }}</td>
                            <td class="py-3 pr-4 max-w-xs truncate" title="{{ $row->reason }}">{{ $row->reason ?: '-' }}</td>
                            <td class="py-3 pr-4"><x-leave-status :status="$row->status" /></td>
                            <td class="py-3">{{ $row->approver?->name ?? '-' }}</td>
                        </tr>
                    @endif
                @empty
                    <tr><td colspan="7" class="py-6 text-center text-slate-500">Tidak ada data untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $rows->links() }}</div>
</x-app-layout>
