<x-app-layout>
    <x-slot name="header">Pengaturan</x-slot>
    <x-settings-tabs />
    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    <div class="flex justify-end mb-4">
        <button type="button" class="btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'vehicle-new')">Tambah kendaraan</button>
    </div>

    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Plat</th><th class="py-2 pr-4 font-medium">Kendaraan</th><th class="py-2 pr-4 font-medium">BBM</th>
                    <th class="py-2 pr-4 font-medium">Konsumsi</th><th class="py-2 pr-4 font-medium">Pemakai</th><th class="py-2 pr-4 font-medium">Status</th><th class="py-2 pr-4 font-medium">Klaim</th><th class="py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($vehicles as $v)
                    <tr>
                        <td class="py-3 pr-4">{{ $v->plate }}</td>
                        <td class="py-3 pr-4">{{ $v->name }}</td>
                        <td class="py-3 pr-4">{{ $v->fuel_label }}</td>
                        <td class="py-3 pr-4">{{ number_format($v->km_per_liter, 1, ',', '.') }} km/L</td>
                        <td class="py-3 pr-4">{{ $v->user?->name ?? '-' }}</td>
                        <td class="py-3 pr-4"><span class="badge {{ $v->is_active ? 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30' : 'bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30' }}">{{ $v->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="py-3 pr-4">{{ $v->claims_count }}</td>
                        <td class="py-3">
                            <div class="flex gap-2">
                                <button type="button" class="act-btn act-edit" x-data x-on:click.prevent="$dispatch('open-modal', 'vehicle-{{ $v->id }}')">Edit</button>
                                @if($v->claims_count === 0)
                                    <form id="del-vehicle-{{ $v->id }}" action="{{ route('admin.vehicles.destroy', $v) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-vehicle-{{ $v->id }}', 'Hapus kendaraan?', 'Kendaraan ini akan dihapus.')">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-6 text-center text-slate-500">Belum ada kendaraan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Konsumsi = km per liter, dipakai menghitung liter wajar di audit. Sales/atasan hanya bisa klaim untuk kendaraan yang dipasang ke akunnya. Kendaraan yang sudah punya klaim tidak bisa dihapus, nonaktifkan saja.</p>

    @php $forms = $vehicles->map(fn ($v) => ['key' => (string) $v->id, 'v' => $v])->push(['key' => 'new', 'v' => null]); @endphp
    @foreach($forms as $f)
        @php $v = $f['v']; $key = $f['key']; $mine = (string) old('_vehicle') === $key; @endphp
        <x-modal name="vehicle-{{ $key }}" :show="$mine" maxWidth="2xl">
            <form method="POST" action="{{ $v ? route('admin.vehicles.update', $v) : route('admin.vehicles.store') }}" class="p-6 space-y-4">
                @csrf
                @if($v) @method('PUT') @endif
                <input type="hidden" name="_vehicle" value="{{ $key }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">{{ $v ? 'Edit ' . $v->plate : 'Kendaraan baru' }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="block text-xs text-slate-500 dark:text-slate-400">Plat nomor
                        <input type="text" name="plate" value="{{ $mine ? old('plate') : ($v?->plate) }}" maxlength="20" required class="glass-input w-full mt-1">
                    </label>
                    <label class="block text-xs text-slate-500 dark:text-slate-400">Merk / model
                        <input type="text" name="name" value="{{ $mine ? old('name') : ($v?->name) }}" maxlength="100" required class="glass-input w-full mt-1">
                    </label>
                    <label class="block text-xs text-slate-500 dark:text-slate-400">Jenis BBM
                        <select name="fuel_type" required class="glass-input w-full mt-1">
                            @foreach(\App\Models\Vehicle::FUEL_TYPES as $val => $text)
                                <option value="{{ $val }}" @selected(($mine ? old('fuel_type') : ($v?->fuel_type ?? 'pertalite')) === $val)>{{ $text }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block text-xs text-slate-500 dark:text-slate-400">Konsumsi (km per liter)
                        <input type="number" name="km_per_liter" value="{{ $mine ? old('km_per_liter') : ($v?->km_per_liter) }}" min="1" max="99" step="0.1" required class="glass-input w-full mt-1">
                    </label>
                </div>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Pemakai (sales / atasan)
                    <select name="user_id" class="glass-input w-full mt-1">
                        <option value="">Belum dipasang</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" @selected((string) ($mine ? old('user_id') : ($v?->user_id)) === (string) $u->id)>{{ $u->name }}{{ $u->employee_id ? ' (' . $u->employee_id . ')' : '' }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Catatan
                    <input type="text" name="notes" value="{{ $mine ? old('notes') : ($v?->notes) }}" maxlength="1000" class="glass-input w-full mt-1">
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($mine ? old('is_active') : ($v?->is_active ?? true)) class="rounded border-gray-300 text-blue-600">
                    Aktif (bisa dipakai klaim)
                </label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
