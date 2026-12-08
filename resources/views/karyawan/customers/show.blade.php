<x-app-layout>
    <x-slot name="header">Detail Customer</x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        <a href="{{ route('karyawan.customers.index') }}" class="inline-flex items-center gap-1 text-sm text-primary hover:underline">&larr; Kembali</a>

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-xl font-semibold text-slate-800 dark:text-white">{{ $customer->label }}</h2>
                    <p class="text-sm text-slate-600 dark:text-slate-300 mt-1">{{ $customer->address ?: 'Alamat belum diisi' }}</p>
                </div>
                <div class="flex gap-2 flex-wrap">
                    @if($customer->is_active)
                        <a href="{{ route('karyawan.visits.create', ['customer' => $customer->id]) }}" class="btn-primary">Mulai Kunjungan</a>
                    @endif
                    <a href="{{ route('karyawan.customers.edit', $customer) }}" class="act-btn act-edit">Edit</a>
                    <form id="del-customer-{{ $customer->id }}" method="POST" action="{{ route('karyawan.customers.destroy', $customer) }}" class="inline">
                        @csrf @method('DELETE')
                        <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-customer-{{ $customer->id }}', 'Hapus customer?', 'Customer yang sudah punya kunjungan tidak bisa dihapus.')">Hapus</button>
                    </form>
                </div>
            </div>

            <dl class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-6 text-sm">
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">PIC</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $customer->pic_name ?: '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Telepon</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $customer->phone ?: '-' }}</dd></div>
                <div><dt class="text-xs text-slate-500 dark:text-slate-400">Koordinat</dt><dd class="font-medium text-slate-800 dark:text-white">{{ $customer->hasCoordinates() ? $customer->latitude . ', ' . $customer->longitude : '-' }}</dd></div>
            </dl>
            @if($customer->notes)<p class="mt-4 text-sm text-slate-700 dark:text-slate-200 whitespace-pre-line">{{ $customer->notes }}</p>@endif
        </div>

        @if($customer->hasCoordinates())
            <div class="glass-panel liquid-card rounded-3xl p-6">
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Lokasi</h3>
                <x-route-map :points="[['lat' => $customer->latitude, 'lng' => $customer->longitude, 'label' => 'B', 'type' => 'visit', 'title' => $customer->label, 'sub' => $customer->address]]" :road="false" size="gm-sm" />
            </div>
        @endif

        <div class="glass-panel liquid-card rounded-3xl p-6">
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-4">Riwayat kunjungan</h3>
            <div class="divide-y divide-slate-300/40 dark:divide-white/10">
                @forelse($visits as $v)
                    <a href="{{ route('karyawan.visits.show', $v) }}" class="flex items-center justify-between py-3 hover:opacity-80">
                        <span class="text-sm text-slate-800 dark:text-white">{{ $v->check_in_at->translatedFormat('d M Y H:i') }} &middot; {{ $v->purpose_label }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">{{ $v->duration_minutes !== null ? $v->duration_minutes . ' m' : 'berjalan' }}</span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500 dark:text-slate-400">Belum pernah dikunjungi.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
