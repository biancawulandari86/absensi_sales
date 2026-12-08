<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>
    <x-bbm-tabs />

    <form method="GET" class="glass-panel liquid-card rounded-3xl p-4 mb-6 grid grid-cols-2 lg:grid-cols-6 gap-3 items-end">
        <label class="block text-xs text-slate-500 dark:text-slate-400">Status
            <select name="status" class="glass-input w-full mt-1">
                <option value="">Semua</option>
                @foreach(\App\Models\FuelClaim::STATUSES as $val => $text)
                    <option value="{{ $val }}" @selected(request('status') === $val)>{{ $text }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Pemakai
            <select name="user_id" class="glass-input w-full mt-1">
                <option value="">Semua</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) request('user_id') === (string) $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Kendaraan
            <select name="vehicle_id" class="glass-input w-full mt-1">
                <option value="">Semua</option>
                @foreach($vehicles as $v)
                    <option value="{{ $v->id }}" @selected((string) request('vehicle_id') === (string) $v->id)>{{ $v->plate }}</option>
                @endforeach
            </select>
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Dari
            <input type="date" name="from" value="{{ request('from') }}" class="glass-input w-full mt-1">
        </label>
        <label class="block text-xs text-slate-500 dark:text-slate-400">Sampai
            <input type="date" name="to" value="{{ request('to') }}" class="glass-input w-full mt-1">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn-primary flex-1">Filter</button>
            <a href="{{ route('admin.bbm.index') }}" class="btn-glass glass-panel">Reset</a>
        </div>
    </form>

    @if($pending > 0)
        <p class="mb-4 text-sm text-amber-700 dark:text-amber-300">
            {{ $pending }} klaim menunggu persetujuan.
            @if(request('status') !== 'pending')<a href="{{ route('admin.bbm.index', ['status' => 'pending']) }}" class="underline">Tampilkan saja</a>@endif
        </p>
    @endif

    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Tanggal</th><th class="py-2 pr-4 font-medium">Pemakai</th><th class="py-2 pr-4 font-medium">Kendaraan</th>
                    <th class="py-2 pr-4 font-medium">Liter</th><th class="py-2 pr-4 font-medium">Total</th><th class="py-2 pr-4 font-medium">Odometer</th>
                    <th class="py-2 pr-4 font-medium">Status</th><th class="py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($claims as $c)
                    <tr>
                        <td class="py-3 pr-4">{{ $c->claim_date->translatedFormat('d M Y') }}</td>
                        <td class="py-3 pr-4">{{ $c->user->name }}</td>
                        <td class="py-3 pr-4">{{ $c->vehicle->plate }}</td>
                        <td class="py-3 pr-4">{{ rtrim(rtrim(number_format($c->liters, 2, ',', '.'), '0'), ',') }} L</td>
                        <td class="py-3 pr-4">Rp {{ number_format($c->total_amount, 0, ',', '.') }}</td>
                        <td class="py-3 pr-4">{{ number_format($c->odometer_km, 0, ',', '.') }} km</td>
                        <td class="py-3 pr-4"><span class="badge {{ $c->status_badge }}">{{ $c->status_label }}</span></td>
                        <td class="py-3"><a href="{{ route('admin.bbm.show', $c) }}" class="act-btn act-view">{{ $c->isPending() ? 'Review' : 'Lihat' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-slate-500">Belum ada klaim BBM.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $claims->links() }}</div>
</x-app-layout>
