<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>

    <div class="max-w-5xl mx-auto space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex items-center gap-2">
                <select name="status" class="glass-input" onchange="this.form.submit()">
                    <option value="">Semua status</option>
                    @foreach(\App\Models\FuelClaim::STATUSES as $val => $text)
                        <option value="{{ $val }}" @selected(request('status') === $val)>{{ $text }}</option>
                    @endforeach
                </select>
            </form>
            @if($hasVehicle)
                <a href="{{ route(my_route_name('bbm.create')) }}" class="btn-primary">Klaim BBM baru</a>
            @endif
        </div>

        @unless($hasVehicle)
            <div class="glass-panel liquid-card rounded-3xl p-6 text-sm text-slate-600 dark:text-slate-300">
                Belum ada kendaraan yang dipasang ke akun Anda. Hubungi admin untuk memasang kendaraan sebelum klaim BBM.
            </div>
        @endunless

        <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
            <table class="w-full text-sm text-left whitespace-nowrap">
                <thead class="text-xs text-slate-500 dark:text-slate-400">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Tanggal nota</th>
                        <th class="py-2 pr-4 font-medium">Kendaraan</th>
                        <th class="py-2 pr-4 font-medium">Liter</th>
                        <th class="py-2 pr-4 font-medium">Total</th>
                        <th class="py-2 pr-4 font-medium">Odometer</th>
                        <th class="py-2 pr-4 font-medium">Status</th>
                        <th class="py-2 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                    @forelse($claims as $c)
                        <tr>
                            <td class="py-3 pr-4">{{ $c->claim_date->translatedFormat('d M Y') }}</td>
                            <td class="py-3 pr-4">{{ $c->vehicle->plate }}</td>
                            <td class="py-3 pr-4">{{ rtrim(rtrim(number_format($c->liters, 2, ',', '.'), '0'), ',') }} L</td>
                            <td class="py-3 pr-4">Rp {{ number_format($c->total_amount, 0, ',', '.') }}</td>
                            <td class="py-3 pr-4">{{ number_format($c->odometer_km, 0, ',', '.') }} km</td>
                            <td class="py-3 pr-4"><span class="badge {{ $c->status_badge }}">{{ $c->status_label }}</span></td>
                            <td class="py-3">
                                <div class="flex gap-2">
                                    <a href="{{ route(my_route_name('bbm.show'), $c) }}" class="act-btn act-view">Lihat</a>
                                    @if($c->isPending())
                                        <form id="del-bbm-{{ $c->id }}" action="{{ route(my_route_name('bbm.destroy'), $c) }}" method="POST">
                                            @csrf @method('DELETE')
                                            <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-bbm-{{ $c->id }}', 'Hapus klaim?', 'Klaim yang masih menunggu akan dihapus.')">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-slate-500">Belum ada klaim BBM.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $claims->links() }}
    </div>
</x-app-layout>
