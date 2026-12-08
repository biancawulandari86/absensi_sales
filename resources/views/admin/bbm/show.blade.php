@php
    $a = $analysis;
    $fmt = fn ($n, $d = 0) => number_format($n, $d, ',', '.');
@endphp
<x-app-layout>
    <x-slot name="header">Klaim BBM</x-slot>
    <x-bbm-tabs />

    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="glass-panel liquid-card rounded-3xl p-6 space-y-4">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-medium text-slate-800 dark:text-white">{{ $claim->user->name }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $claim->vehicle->label }} &middot; nota {{ $claim->claim_date->translatedFormat('d F Y') }}</p>
                </div>
                <span class="badge {{ $claim->status_badge }}">{{ $claim->status_label }}</span>
            </div>

            <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Jenis BBM</dt><dd class="text-slate-800 dark:text-white">{{ $claim->fuel_label }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Liter</dt><dd class="text-slate-800 dark:text-white">{{ $fmt($claim->liters, 2) }} L{{ $claim->full_tank ? ' (penuh)' : ' (tidak penuh)' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Total</dt><dd class="text-slate-800 dark:text-white">Rp {{ $fmt($claim->total_amount) }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Harga per liter</dt><dd class="text-slate-800 dark:text-white">Rp {{ $fmt($claim->price_per_liter ?? 0) }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Odometer (input)</dt><dd class="text-slate-800 dark:text-white">{{ $fmt($claim->odometer_km) }} km</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Konsumsi kendaraan</dt><dd class="text-slate-800 dark:text-white">{{ $fmt($claim->vehicle->km_per_liter, 1) }} km/L</dd></div>
            </dl>
            @if($claim->notes)<p class="text-sm text-slate-600 dark:text-slate-300">Catatan: {{ $claim->notes }}</p>@endif

            @if($claim->receipt_url)
                <a href="{{ $claim->receipt_url }}" target="_blank" rel="noopener" class="block">
                    <img src="{{ $claim->receipt_url }}" alt="Foto nota BBM" class="rounded-2xl w-full">
                </a>
            @endif
        </div>

        <div class="space-y-6">
            <div class="glass-panel liquid-card rounded-3xl p-6 space-y-3">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">Cek km vs liter</h3>
                @if($a['baseline'])
                    <p class="text-xs text-slate-500 dark:text-slate-400">Pembanding: klaim disetujui {{ $a['baseline']->claim_date->translatedFormat('d M Y') }}, odometer {{ $fmt($a['baseline']->odometer_km) }} km.</p>
                @endif

                @if($a['odo_km'] !== null)
                    <dl class="grid grid-cols-2 gap-4 text-sm">
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Km odometer</dt><dd class="text-slate-800 dark:text-white">{{ $fmt($a['odo_km']) }} km</dd></div>
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Km GPS kerja</dt><dd class="text-slate-800 dark:text-white">{{ $a['gps_km'] !== null ? $fmt($a['gps_km'], 1) . ' km' . ($a['gps_estimated'] ? ' (est.)' : '') : '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Liter wajar (odometer)</dt><dd class="text-slate-800 dark:text-white">{{ $a['liters_expected'] !== null ? $fmt($a['liters_expected'], 2) . ' L' : '-' }}</dd></div>
                        <div><dt class="text-xs text-slate-500 dark:text-slate-400">Liter di nota</dt><dd class="text-slate-800 dark:text-white">{{ $fmt($a['liters_bought'], 2) }} L{{ $a['liters_diff_pct'] !== null ? ' (' . ($a['liters_diff_pct'] > 0 ? '+' : '') . $fmt($a['liters_diff_pct'], 1) . '%)' : '' }}</dd></div>
                    </dl>
                @endif
                @if($a['gps_note'])<p class="text-xs text-slate-500 dark:text-slate-400">{{ $a['gps_note'] }}</p>@endif

                <div class="space-y-2"><x-fuel-flags :flags="$a['flags']" />@if(!$a['flags'])<p class="text-xs text-emerald-700 dark:text-emerald-300">Tidak ada tanda tidak wajar (toleransi {{ $fmt($a['tolerance'], 0) }}%).</p>@endif</div>
                <p class="text-xs text-slate-500 dark:text-slate-400">Km GPS hanya titik kerja + kunjungan, jadi batas bawah. Liter wajar mengasumsikan tiap klaim isi penuh.</p>
            </div>

            <div class="glass-panel liquid-card rounded-3xl p-6 space-y-4">
                @if($claim->isPending())
                    <form method="POST" action="{{ route('admin.bbm.approve', $claim) }}" class="space-y-3">
                        @csrf
                        <h3 class="text-base font-medium text-slate-800 dark:text-white">Setujui klaim</h3>
                        <label class="block text-xs text-slate-500 dark:text-slate-400">Odometer (cocokkan dengan foto nota)
                            <input type="number" name="odometer_km" value="{{ old('odometer_km', $claim->odometer_km) }}" min="0" step="1" required class="glass-input w-full mt-1">
                        </label>
                        <label class="block text-xs text-slate-500 dark:text-slate-400">Catatan (opsional)
                            <input type="text" name="review_note" maxlength="500" value="{{ old('review_note') }}" class="glass-input w-full mt-1">
                        </label>
                        <button type="submit" class="btn-primary w-full">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('admin.bbm.reject', $claim) }}" class="space-y-3 border-t border-slate-300/40 dark:border-white/10 pt-4">
                        @csrf
                        <label class="block text-xs text-slate-500 dark:text-slate-400">Alasan penolakan
                            <input type="text" name="review_note" maxlength="500" required class="glass-input w-full mt-1">
                        </label>
                        <button type="submit" class="btn-glass glass-panel w-full">Tolak</button>
                    </form>
                @else
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        {{ $claim->status_label }} {{ $claim->reviewer?->name ? 'oleh ' . $claim->reviewer->name . ' ' : '' }}pada {{ $claim->reviewed_at?->translatedFormat('d F Y H:i') }}.
                        @if($claim->review_note)<br>Catatan: {{ $claim->review_note }}@endif
                    </p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
