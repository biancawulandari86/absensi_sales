<x-app-layout>
    <x-slot name="header">Pengaturan</x-slot>
    <x-settings-tabs />
    @if($errors->any())
        <x-input-error :messages="$errors->all()" class="mb-4" />
    @endif

    <div class="flex justify-end mb-4">
        <button type="button" class="btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'type-new')">Tambah jenis cuti</button>
    </div>

    <div class="glass-panel liquid-card rounded-3xl p-6 overflow-x-auto">
        <table class="w-full text-sm text-left whitespace-nowrap">
            <thead class="text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="py-2 pr-4 font-medium">Nama</th><th class="py-2 pr-4 font-medium">Kuota</th><th class="py-2 pr-4 font-medium">Bukti</th><th class="py-2 pr-4 font-medium">Status</th><th class="py-2 pr-4 font-medium">Dipakai</th><th class="py-2 font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-300/40 dark:divide-white/10 text-slate-700 dark:text-slate-200">
                @forelse($types as $type)
                    <tr>
                        <td class="py-3 pr-4">{{ $type->name }}</td>
                        <td class="py-3 pr-4">{{ $type->quotaLabel() }}</td>
                        <td class="py-3 pr-4">{{ $type->requires_attachment ? 'Wajib lampiran' : 'Opsional' }}</td>
                        <td class="py-3 pr-4"><span class="badge {{ $type->is_active ? 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30' : 'bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30' }}">{{ $type->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td class="py-3 pr-4">{{ $type->leaves_count }} pengajuan</td>
                        <td class="py-3">
                            <div class="flex gap-2">
                                <button type="button" class="act-btn act-edit" x-data x-on:click.prevent="$dispatch('open-modal', 'type-{{ $type->id }}')">Edit</button>
                                @if($type->leaves_count === 0)
                                    <form id="del-type-{{ $type->id }}" action="{{ route('admin.leave-types.destroy', $type) }}" method="POST">
                                        @csrf @method('DELETE')
                                        <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-type-{{ $type->id }}', 'Hapus jenis cuti?', 'Jenis ini akan dihapus.')">Hapus</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-slate-500">Belum ada jenis cuti.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Kuota kosong = tanpa batas. Kuota per sales bisa diubah di menu Cuti &gt; Saldo Cuti. Jenis yang sudah dipakai tidak bisa dihapus, nonaktifkan saja.</p>

    @php $forms = $types->map(fn ($t) => ['key' => (string) $t->id, 'type' => $t])->push(['key' => 'new', 'type' => null]); @endphp
    @foreach($forms as $f)
        @php $t = $f['type']; $key = $f['key']; $mine = (string) old('_type') === $key; @endphp
        <x-modal name="type-{{ $key }}" :show="$mine" maxWidth="2xl">
            <form method="POST" action="{{ $t ? route('admin.leave-types.update', $t) : route('admin.leave-types.store') }}" class="p-6 space-y-4">
                @csrf
                @if($t) @method('PUT') @endif
                <input type="hidden" name="_type" value="{{ $key }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">{{ $t ? 'Edit ' . $t->name : 'Jenis cuti baru' }}</h3>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Nama
                    <input type="text" name="name" value="{{ $mine ? old('name') : ($t?->name) }}" maxlength="100" required class="glass-input w-full mt-1">
                </label>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Kuota per tahun (hari, kosong = tanpa batas)
                    <input type="number" name="quota_days" value="{{ $mine ? old('quota_days') : ($t?->quota_days) }}" min="0" max="365" class="glass-input w-full mt-1">
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="requires_attachment" value="0">
                    <input type="checkbox" name="requires_attachment" value="1" @checked($mine ? old('requires_attachment') : ($t?->requires_attachment ?? false)) class="rounded border-gray-300 text-blue-600">
                    Wajib lampiran bukti
                </label>
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked($mine ? old('is_active') : ($t?->is_active ?? true)) class="rounded border-gray-300 text-blue-600">
                    Aktif (bisa dipilih sales)
                </label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
