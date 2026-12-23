<x-app-layout>
    <x-slot name="header">Pengumuman</x-slot>

    <div class="max-w-4xl mx-auto space-y-4">
        @if($errors->any())
            <x-input-error :messages="$errors->all()" />
        @endif

        <div class="flex justify-end">
            <button type="button" class="btn-primary" x-data x-on:click.prevent="$dispatch('open-modal', 'ann-new')">Tambah pengumuman</button>
        </div>

        @forelse($announcements as $a)
            <article class="glass-panel liquid-card rounded-3xl p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="text-base font-semibold text-slate-800 dark:text-white break-words">{{ $a->title }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $a->created_at->translatedFormat('d F Y H:i') }}</p>
                    </div>
                    <span class="badge {{ $a->is_active ? 'bg-emerald-400/20 text-emerald-700 dark:text-emerald-300 border-emerald-400/30' : 'bg-slate-400/20 text-slate-600 dark:text-slate-300 border-slate-400/30' }}">{{ $a->is_active ? 'Tampil' : 'Disembunyikan' }}</span>
                </div>
                <p class="mt-3 text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line break-words">{{ $a->body }}</p>
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    @if($a->file_path)
                        <a href="{{ $a->file_url }}" target="_blank" rel="noopener" class="btn-glass glass-panel text-sm break-all">PDF: {{ $a->file_name }}</a>
                    @endif
                    <button type="button" class="act-btn act-edit" x-data x-on:click.prevent="$dispatch('open-modal', 'ann-{{ $a->id }}')">Edit</button>
                    <form id="del-ann-{{ $a->id }}" action="{{ route('admin.announcements.destroy', $a) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-ann-{{ $a->id }}', 'Hapus pengumuman?', 'Pengumuman dan dokumennya akan dihapus.')">Hapus</button>
                    </form>
                </div>
            </article>
        @empty
            <div class="glass-panel liquid-card rounded-3xl p-8 text-center text-sm text-slate-500 dark:text-slate-400">Belum ada pengumuman.</div>
        @endforelse

        {{ $announcements->links() }}
    </div>

    @php $forms = collect($announcements->items())->map(fn ($a) => ['key' => (string) $a->id, 'a' => $a])->push(['key' => 'new', 'a' => null]); @endphp
    @foreach($forms as $f)
        @php $a = $f['a']; $key = $f['key']; $mine = (string) old('_ann') === $key; @endphp
        <x-modal name="ann-{{ $key }}" :show="$mine" maxWidth="2xl">
            <form method="POST" action="{{ $a ? route('admin.announcements.update', $a) : route('admin.announcements.store') }}" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                @if($a) @method('PUT') @endif
                <input type="hidden" name="_ann" value="{{ $key }}">
                <h3 class="text-base font-medium text-slate-800 dark:text-white">{{ $a ? 'Edit pengumuman' : 'Pengumuman baru' }}</h3>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Judul
                    <input type="text" name="title" value="{{ $mine ? old('title') : $a?->title }}" maxlength="150" required class="glass-input w-full mt-1">
                </label>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Keterangan
                    <textarea name="body" rows="5" maxlength="5000" required class="glass-input w-full mt-1">{{ $mine ? old('body') : $a?->body }}</textarea>
                </label>
                <label class="block text-xs text-slate-500 dark:text-slate-400">Dokumen PDF (opsional, maksimal 4 MB)
                    <input type="file" name="file" accept="application/pdf" class="block w-full mt-1 text-sm">
                </label>
                @if($a?->file_path)
                    <p class="text-xs text-slate-500 dark:text-slate-400 break-all">Saat ini: {{ $a->file_name }}. Pilih file baru untuk mengganti.</p>
                    <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                        <input type="checkbox" name="remove_file" value="1" class="rounded border-gray-300 text-blue-600"> Hapus dokumen
                    </label>
                @endif
                <label class="flex items-center gap-2 text-sm text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="is_active" value="1" @checked($mine ? old('is_active') : ($a?->is_active ?? true)) class="rounded border-gray-300 text-blue-600">
                    Tampilkan ke sales
                </label>
                <div class="flex justify-end gap-3">
                    <button type="button" class="btn-glass glass-panel" x-on:click="$dispatch('close')">Batal</button>
                    <button type="submit" class="btn-primary">Simpan</button>
                </div>
            </form>
        </x-modal>
    @endforeach
</x-app-layout>
