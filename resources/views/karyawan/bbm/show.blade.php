<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>

    <div class="max-w-3xl mx-auto space-y-6">
        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div>
                    <h2 class="text-base font-medium text-slate-800 dark:text-white">{{ $claim->vehicle->label }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Nota tanggal {{ $claim->claim_date->translatedFormat('d F Y') }}</p>
                </div>
                <span class="badge {{ $claim->status_badge }}">{{ $claim->status_label }}</span>
            </div>

            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Jenis BBM</dt><dd class="text-slate-800 dark:text-white">{{ $claim->fuel_label }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Liter</dt><dd class="text-slate-800 dark:text-white">{{ rtrim(rtrim(number_format($claim->liters, 2, ',', '.'), '0'), ',') }} L{{ $claim->full_tank ? ' (penuh)' : '' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Total</dt><dd class="text-slate-800 dark:text-white">Rp {{ number_format($claim->total_amount, 0, ',', '.') }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Harga per liter</dt><dd class="text-slate-800 dark:text-white">Rp {{ number_format($claim->price_per_liter ?? 0, 0, ',', '.') }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Odometer</dt><dd class="text-slate-800 dark:text-white">{{ number_format($claim->odometer_km, 0, ',', '.') }} km</dd></div>
            </dl>

            @if($claim->notes)
                <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">{{ $claim->notes }}</p>
            @endif

            @if($claim->reviewed_at)
                <div class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                    Diproses {{ $claim->reviewer?->name ? 'oleh ' . $claim->reviewer->name . ' ' : '' }}pada {{ $claim->reviewed_at->translatedFormat('d F Y H:i') }}.
                    @if($claim->review_note)<br>Catatan admin: {{ $claim->review_note }}@endif
                </div>
            @endif

            @if($claim->receipt_url)
                <a href="{{ $claim->receipt_url }}" target="_blank" rel="noopener" class="block mt-4">
                    <img src="{{ $claim->receipt_url }}" alt="Foto nota BBM" class="rounded-2xl w-full max-w-sm">
                </a>
            @endif
        </div>

        <a href="{{ route(my_route_name('bbm.index')) }}" class="btn-glass glass-panel inline-block">Kembali</a>
    </div>
</x-app-layout>
