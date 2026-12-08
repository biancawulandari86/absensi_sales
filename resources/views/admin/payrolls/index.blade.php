<x-app-layout>
    <x-slot name="header">Payroll Management</x-slot>
    @php $rp = fn ($v) => number_format((float) $v, 0, ',', '.'); @endphp

    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    @if(isset($summary))
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            @foreach(['Total Employees' => $summary['total_employees'], 'Total Payroll' => 'Rp ' . $rp($summary['total_payroll']), 'Average Salary' => 'Rp ' . $rp($summary['average_salary'])] as $label => $value)
                <div class="glass-panel liquid-card rounded-3xl p-5">
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}</p>
                    <p class="text-2xl font-semibold text-slate-800 dark:text-white mt-1">{{ $value }}</p>
                </div>
            @endforeach
        </div>
    @endif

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
                    <option value="atasan" @selected(request('role') === 'atasan')>Atasan</option>
                </select>
            </div>
            <div>
                <label for="f-sort" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Urutkan</label>
                <select id="f-sort" name="sort" class="w-full glass-input">
                    <option value="name" @selected(request('sort', 'name') === 'name')>Nama A-Z</option>
                    <option value="total_desc" @selected(request('sort') === 'total_desc')>Total tertinggi</option>
                    <option value="total_asc" @selected(request('sort') === 'total_asc')>Total terendah</option>
                </select>
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary flex-1">Filter</button>
                @if(request()->hasAny(['q', 'role', 'sort']))<a href="{{ route('admin.payrolls.index', ['period' => $period]) }}" class="btn-glass">Reset</a>@endif
            </div>
        </div>
    </form>

    <div class="flex justify-end mb-4">
        <button type="button" class="btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'generate-payroll')">Generate Payroll</button>
    </div>

    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Employee</th><th class="py-2 pr-4 font-medium">Period</th><th class="py-2 pr-4 font-medium">Base Salary</th><th class="py-2 pr-4 font-medium">Total Salary</th><th class="py-2 font-medium">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($payrolls as $payroll)
                    <tr>
                        <td class="py-3 pr-4">{{ $payroll->user->name }}<span class="block text-xs text-slate-500">{{ $payroll->user->employee_id }}</span></td>
                        <td class="py-3 pr-4">{{ \Carbon\Carbon::parse($payroll->period . '-01')->format('F Y') }}</td>
                        <td class="py-3 pr-4">Rp {{ $rp($payroll->base_salary) }}</td>
                        <td class="py-3 pr-4 font-medium text-slate-900 dark:text-white">Rp {{ $rp($payroll->total_salary) }}</td>
                        <td class="py-3">
                            <div class="flex gap-2">
                                <a href="{{ route('admin.payrolls.show', $payroll) }}" class="act-btn act-view">View</a>
                                <a href="{{ route('admin.payrolls.download', $payroll) }}" class="act-btn act-edit">Download</a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-6 text-center text-slate-500">Tidak ada payroll untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $payrolls->links() }}</div>

    <x-modal name="generate-payroll" maxWidth="md">
        <form action="{{ route('admin.payrolls.generate') }}" method="POST" class="p-6 space-y-4">
            @csrf
            <h3 class="text-base font-medium text-slate-800 dark:text-white">Generate Payroll</h3>
            <label class="block text-xs text-slate-500 dark:text-slate-400">Period
                <input type="month" name="period" value="{{ $period }}" required class="glass-input w-full mt-1">
            </label>
            <p class="text-xs text-slate-500 dark:text-slate-400">Semua sales dan atasan. Generate ulang menimpa koreksi slip.</p>
            <div class="flex justify-end gap-3">
                <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Cancel</button>
                <button type="submit" class="btn-primary">Generate</button>
            </div>
        </form>
    </x-modal>
</x-app-layout>
