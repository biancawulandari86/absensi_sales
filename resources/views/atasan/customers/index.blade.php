<x-app-layout>
    <x-slot name="header">Customer</x-slot>

    <div class="max-w-6xl mx-auto space-y-6">
        <form method="GET" class="glass-panel rounded-3xl p-4 flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[14rem]">
                <label for="f-q" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Cari</label>
                <input id="f-q" type="text" name="q" value="{{ request('q') }}" placeholder="Nama / perusahaan / alamat" class="glass-input">
            </div>
            <div class="min-w-[12rem]">
                <label for="f-user" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Sales pemilik</label>
                <select id="f-user" name="user_id" class="w-full glass-input">
                    <option value="">Semua sales tim</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" @selected((string) request('user_id') === (string) $emp->id)>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[9rem]">
                <label for="f-status" class="block text-xs text-slate-500 dark:text-slate-400 mb-1 ml-1">Status</label>
                <select id="f-status" name="status" class="w-full glass-input">
                    <option value="">Semua</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
            </div>
            <button type="submit" class="btn-primary ml-0">Filter</button>
            @if(request()->hasAny(['q', 'user_id', 'status']))<a href="{{ route('atasan.customers.index') }}" class="btn-glass glass-panel">Reset</a>@endif
        </form>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-xs text-slate-500 dark:text-slate-400">
                            <th class="py-2 pr-4 font-medium">Customer</th>
                            <th class="py-2 pr-4 font-medium">Sales</th>
                            <th class="py-2 pr-4 font-medium">PIC / Telepon</th>
                            <th class="py-2 pr-4 font-medium">Alamat</th>
                            <th class="py-2 pr-4 font-medium">Kunjungan</th>
                            <th class="py-2 font-medium"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-300/40 dark:divide-white/10">
                        @forelse($customers as $c)
                            <tr>
                                <td class="py-3 pr-4">
                                    <p class="text-slate-800 dark:text-white">{{ $c->name }}</p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $c->company }}</p>
                                    @unless($c->is_active)<span class="badge bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30">Nonaktif</span>@endunless
                                </td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $c->owner?->name }}</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $c->pic_name }}<br><span class="text-xs">{{ $c->phone }}</span></td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300 max-w-xs"><p class="truncate">{{ $c->full_address }}</p>@if($c->addresses_count)<span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">+{{ $c->addresses_count }} alamat lain</span>@endif</td>
                                <td class="py-3 pr-4 text-slate-600 dark:text-slate-300">{{ $c->visits_count }}</td>
                                <td class="py-3">
                                    <div class="flex flex-wrap gap-2 justify-end">
                                        <a href="{{ route('atasan.customers.show', $c) }}" class="act-btn act-view">Lihat</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-slate-500 dark:text-slate-400">Belum ada customer milik tim kamu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $customers->links() }}</div>
        </div>
    </div>
</x-app-layout>
