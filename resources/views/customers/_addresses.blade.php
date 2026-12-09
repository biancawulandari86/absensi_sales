{{-- Daftar alamat customer (utama + tambahan) + peta semua titik.
     Param: $customer, $prefix (admin|karyawan|atasan), $editable (bool), $canVisit (bool, hanya sales). --}}
@php
    $editable = $editable ?? false;
    $canVisit = $canVisit ?? false;
    $extras = $customer->addresses;
    $mapPoints = [];
    $i = 0;
    if ($customer->hasCoordinates()) {
        $mapPoints[] = ['lat' => $customer->latitude, 'lng' => $customer->longitude, 'label' => chr(65 + $i++), 'type' => 'visit', 'title' => $customer->label . ' - Alamat utama', 'sub' => $customer->full_address];
    }
    foreach ($extras as $a) {
        if ($a->is_active && $a->hasCoordinates() && $i < 26) {
            $mapPoints[] = ['lat' => $a->latitude, 'lng' => $a->longitude, 'label' => chr(65 + $i++), 'type' => 'visit', 'title' => $customer->label . ' - ' . $a->label, 'sub' => $a->full_address];
        }
    }
@endphp

@if(count($mapPoints))
    <div class="glass-panel liquid-card rounded-3xl p-6">
        <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Lokasi{{ count($mapPoints) > 1 ? ' (' . count($mapPoints) . ' titik)' : '' }}</h3>
        <x-route-map :points="$mapPoints" :road="false" size="gm-sm" />
    </div>
@endif

<div class="glass-panel liquid-card rounded-3xl p-6">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <h3 class="text-base font-medium text-slate-800 dark:text-white">Alamat ({{ 1 + $extras->count() }})</h3>
        @if($editable)
            <a href="{{ route($prefix . '.customers.addresses.create', $customer) }}" class="btn-primary">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Alamat
            </a>
        @endif
    </div>

    <div class="divide-y divide-slate-300/40 dark:divide-white/10">
        {{-- Alamat utama --}}
        <div class="py-3 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-sm font-medium text-slate-800 dark:text-white">
                    Alamat utama
                    <span class="badge bg-sky-400/20 text-sky-700 dark:text-sky-300 border-sky-400/30">Utama</span>
                    @unless($customer->hasCoordinates())<span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Tanpa titik</span>@endunless
                </p>
                <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $customer->full_address ?: 'Alamat belum diisi' }}</p>
            </div>
            <div class="flex gap-2 flex-wrap">
                @if($canVisit && $customer->is_active)
                    <a href="{{ route('karyawan.visits.create', ['customer' => $customer->id]) }}" class="act-btn act-view">Kunjungi</a>
                @endif
                @if($editable)
                    <a href="{{ route($prefix . '.customers.edit', $customer) }}" class="act-btn act-edit">Edit</a>
                @endif
            </div>
        </div>

        {{-- Alamat tambahan --}}
        @foreach($extras as $a)
            <div class="py-3 flex flex-wrap items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-sm font-medium text-slate-800 dark:text-white">
                        {{ $a->label }}
                        @unless($a->is_active)<span class="badge bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30">Nonaktif</span>@endunless
                        @unless($a->hasCoordinates())<span class="badge bg-amber-400/20 text-amber-700 dark:text-amber-300 border-amber-400/30">Tanpa titik</span>@endunless
                    </p>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $a->full_address ?: 'Alamat belum diisi' }}</p>
                    @if($a->notes)<p class="text-xs text-slate-500 dark:text-slate-400 mt-1 whitespace-pre-line">{{ $a->notes }}</p>@endif
                </div>
                <div class="flex gap-2 flex-wrap">
                    @if($canVisit && $customer->is_active && $a->is_active)
                        <a href="{{ route('karyawan.visits.create', ['customer' => $customer->id, 'address' => $a->id]) }}" class="act-btn act-view">Kunjungi</a>
                    @endif
                    @if($editable)
                        <a href="{{ route($prefix . '.customers.addresses.edit', [$customer, $a]) }}" class="act-btn act-edit">Edit</a>
                        <form id="del-address-{{ $a->id }}" method="POST" action="{{ route($prefix . '.customers.addresses.destroy', [$customer, $a]) }}" class="inline">
                            @csrf @method('DELETE')
                            <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-address-{{ $a->id }}', 'Hapus alamat?', 'Alamat yang sudah punya kunjungan tidak bisa dihapus, nonaktifkan saja.')">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    @if($extras->isEmpty())
        <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Belum ada alamat tambahan. Customer dengan lebih dari satu lokasi (cabang, gudang, toko kedua) bisa ditambah alamatnya, lalu dipilih saat kunjungan.</p>
    @endif
</div>
