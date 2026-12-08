<x-app-layout>
    <x-slot name="header">Saldo Cuti</x-slot>
    <x-cuti-tabs />
    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    <form method="GET" class="flex items-end gap-2 mb-4">
        <label class="text-xs text-slate-500 dark:text-slate-400">Tahun
            <input type="number" name="year" value="{{ $year }}" min="2020" max="2100" class="glass-input w-28 mt-1">
        </label>
        <button type="submit" class="btn-glass glass-panel">Tampilkan</button>
    </form>

    <div x-data="{ q: '' }">
        <input type="search" x-model="q" placeholder="Cari nama atau NIK" aria-label="Cari sales" class="glass-input w-full sm:w-72 mb-4">
        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Nama</th>
                        @foreach($types as $t)<th class="py-2 pr-4 font-medium">{{ $t->name }}</th>@endforeach
                        <th class="py-2 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($users as $user)
                        <tr data-search="{{ mb_strtolower($user->name . ' ' . $user->employee_id) }}" x-show="$el.dataset.search.includes(q.toLowerCase())">
                            <td class="py-3 pr-4">{{ $user->name }}<span class="block text-xs text-slate-500">{{ $user->employee_id }}</span></td>
                            @foreach($types as $t)
                                @php $row = $summary[$user->id][$t->id] ?? null; @endphp
                                <td class="py-3 pr-4">
                                    @if($row)
                                        @if($row->remaining === null) Tanpa batas @else Sisa {{ $row->remaining }} / {{ $row->quota }} @endif
                                        <span class="block text-xs text-slate-500">terpakai {{ $row->used }} · menunggu {{ $row->pending }}</span>
                                    @endif
                                </td>
                            @endforeach
                            <td class="py-3"><button type="button" class="act-btn act-edit" x-on:click.prevent="$dispatch('open-modal', 'quota-{{ $user->id }}')">Atur kuota</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ $types->count() + 2 }}" class="py-6 text-center text-slate-500">Belum ada sales.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach($users as $user)
        <x-modal name="quota-{{ $user->id }}" :show="(int) old('_user') === $user->id" maxWidth="2xl">
            <form method="POST" action="{{ route('admin.cuti.balances.update', $user) }}" class="p-6">
                @csrf @method('PUT')
                <input type="hidden" name="_user" value="{{ $user->id }}">
                <input type="hidden" name="year" value="{{ $year }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Kuota cuti {{ $user->name }} - {{ $year }}</h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 mb-4">Kosongkan untuk memakai kuota bawaan jenis cuti.</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($types as $t)
                        <label class="text-xs text-slate-500 dark:text-slate-400">{{ $t->name }} (hari)
                            <input type="number" name="quotas[{{ $t->id }}]" value="{{ $overrides[$user->id . '-' . $t->id] ?? '' }}" min="0" max="365" placeholder="Bawaan: {{ $t->quota_days ?? 'tanpa batas' }}" class="glass-input w-full mt-1">
                        </label>
                    @endforeach
                </div>
                <div class="flex justify-end gap-3 mt-5">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
