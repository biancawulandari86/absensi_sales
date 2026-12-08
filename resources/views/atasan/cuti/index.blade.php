<x-app-layout>
    <x-slot name="header">Cuti Tim</x-slot>
    <form method="GET" class="glass-panel rounded-3xl p-4 mb-6">
        <div class="flex flex-wrap items-end gap-3">
            <label class="text-xs text-slate-500 dark:text-slate-400">Saldo tahun
                <input type="text" data-year name="year" value="{{ $year }}" onchange="this.form.submit()" class="glass-input w-28 mt-1">
            </label>
            <label class="text-xs text-slate-500 dark:text-slate-400">Status
                <select name="status" class="glass-input w-full mt-1">
                    <option value="">Semua</option>
                    @foreach(['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $v => $t)
                        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $t }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs text-slate-500 dark:text-slate-400">Sales
                <select name="user_id" class="glass-input w-full mt-1">
                    <option value="">Semua</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" @selected((string) request('user_id') === (string) $e->id)>{{ $e->name }}</option>
                    @endforeach
                </select>
            </label>
            <button type="submit" class="btn-primary">Filter</button>
            @if(request()->hasAny(['status', 'user_id', 'year']))<a href="{{ route('atasan.cuti.index') }}" class="btn-glass">Reset</a>@endif
        </div>
    </form>

    <h3 class="text-sm font-medium text-slate-700 dark:text-slate-200 mb-3">Saldo cuti {{ $year }}</h3>
    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto mb-6">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Nama</th>
                    @foreach($balances->first() ?? [] as $row)
                        <th class="py-2 pr-4 font-medium">{{ $row->type->name }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($employees as $e)
                    <tr>
                        <td class="py-3 pr-4">{{ $e->name }}<span class="block text-xs text-slate-500">{{ $e->employee_id }}</span></td>
                        @foreach($balances[$e->id] as $row)
                            <td class="py-3 pr-4">
                                @if($row->remaining === null) Tanpa batas @else Sisa {{ $row->remaining }} / {{ $row->quota }} @endif
                                <span class="block text-xs text-slate-500">terpakai {{ $row->used }} · menunggu {{ $row->pending }}</span>
                            </td>
                        @endforeach
                    </tr>
                @empty
                    <tr><td class="py-6 text-center text-slate-500">Belum ada sales di bawah Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <h3 class="text-sm font-medium text-slate-700 dark:text-slate-200 mb-3">Pengajuan cuti</h3>
    <x-cuti-table :leaves="$leaves" prefix="atasan" />
    <div class="mt-6">{{ $leaves->links() }}</div>
</x-app-layout>
