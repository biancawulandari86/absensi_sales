<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4 max-w-3xl mx-auto">
        @if (session('success'))<div class="glass-panel alert tone-success rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl alert tone-danger p-3 text-sm">{{ $errors->first() }}</div>@endif
<div class="flex gap-2 text-sm"><a href="{{ route('admin.quizzes.index') }}" class="px-4 py-2 rounded-full {{ request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Bikin Kuis</a><a href="{{ route('admin.quizzes.history') }}" class="px-4 py-2 rounded-full {{ !request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Riwayat Kuis</a></div>
<form method="POST" action="{{ route('admin.quizzes.store') }}" class="space-y-4 text-sm"
    x-data="{ target: @js(old('target', 'karyawan')), n: 1, items: Object.values(@js(old('items', [['q' => '', 'type' => 'pilihan']]))).map((x, i) => ({ q: '', type: 'pilihan', accept: '', answer: '', options: ['', '', '', ''], ...x, id: 'o' + i })),
        add() { this.items.push({ q: '', type: 'pilihan', accept: '', answer: '', options: ['', '', '', ''], id: 'n' + this.n++ }) } }">
    @csrf
    <div class="glass-panel rounded-3xl p-5 space-y-3">
        <input name="title" value="{{ old('title') }}" placeholder="Judul kuis" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent text-lg font-semibold">
        <div class="grid grid-cols-2 gap-3">
            <label>Dibuka tanggal<input type="date" name="starts_on" value="{{ old('starts_on', today()->toDateString()) }}" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent"></label>
            <label>Ditutup tanggal<input type="date" name="ends_on" value="{{ old('ends_on') }}" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent"></label>
        </div>
        <select name="target" x-model="target" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
            <option value="karyawan">Semua sales</option><option value="atasan">Semua koordinator</option><option value="pilih">Pilih orang</option>
        </select>
        <div x-show="target === 'pilih'" class="grid gap-2 md:grid-cols-2">
            @foreach ($people as $p)
                <label class="flex items-center gap-2"><input type="checkbox" name="user_ids[]" value="{{ $p->id }}" @checked(in_array($p->id, old('user_ids', [])))> {{ $p->name }} ({{ $p->role->name === 'atasan' ? 'koordinator' : 'sales' }})</label>
            @endforeach
        </div>
    </div>
    <template x-for="(item, i) in items" :key="item.id">
        <div class="glass-panel rounded-3xl p-5 space-y-3">
            <div class="flex gap-2">
                <input :name="`items[${i}][q]`" x-model="item.q" :placeholder="'Pertanyaan ' + (i + 1)" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
                <select :name="`items[${i}][type]`" x-model="item.type" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent !w-40"><option value="pilihan">Pilihan ganda</option><option value="isian">Isian</option></select>
            </div>
            <div x-show="item.type === 'pilihan'" class="space-y-2">
                <template x-for="(letter, j) in ['A', 'B', 'C', 'D']" :key="letter">
                    <div class="flex items-center gap-2">
                        <input type="radio" :name="`items[${i}][answer]`" :value="j" x-model="item.answer" title="Jawaban benar">
                        <span x-text="letter"></span>
                        <input :name="`items[${i}][options][${j}]`" x-model="item.options[j]" :placeholder="'Pilihan ' + letter" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
                    </div>
                </template>
                <p class="text-xs text-slate-500">Klik bulatan di jawaban yang benar.</p>
            </div>
            <input x-show="item.type === 'isian'" :name="`items[${i}][accept]`" x-model="item.accept" placeholder="Kunci jawaban (alternatif pisah |)" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
            <button type="button" x-show="items.length > 1" @click="items.splice(i, 1)" class="text-red-600">Hapus soal</button>
        </div>
    </template>
    <div class="flex gap-3">
        <button type="button" @click="add()" class="glass-panel px-5 py-2 rounded-full">+ Tambah soal</button>
        <button class="thumb-action px-5 py-2 rounded-full bg-primary text-white">Kirim kuis</button>
    </div>
</form>
    </div>
</x-app-layout>
