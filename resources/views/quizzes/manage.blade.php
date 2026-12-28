<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4">
        @if (session('success'))<div class="glass-panel rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl p-3 text-sm text-red-600">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('admin.quizzes.store') }}" class="glass-panel rounded-3xl p-5 space-y-3" x-data="{ target: @js(old('target', 'karyawan')) }">
            @csrf
            <input name="title" value="{{ old('title') }}" placeholder="Judul kuis" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
            <textarea name="body" rows="10" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent" placeholder="Apa kepanjangan SOP?&#10;*Standard Operating Procedure&#10;Sales Order Plan&#10;&#10;Ibu kota Jawa Timur?&#10;=Surabaya|Kota Surabaya">{{ old('body') }}</textarea>
            <p class="text-xs text-slate-500">Antar soal beri 1 baris kosong. Baris pertama soal, berikutnya pilihan. Pilihan ganda: tandai jawaban benar dengan * (huruf A, B, C, D otomatis). Isian: satu baris =jawaban, alternatif dipisah |.</p>
            <select name="target" x-model="target" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
                <option value="karyawan">Semua sales</option>
                <option value="atasan">Semua atasan</option>
                <option value="pilih">Pilih orang</option>
            </select>
            <div x-show="target === 'pilih'" class="grid gap-2 md:grid-cols-3 text-sm">
                @foreach ($people as $p)
                    <label class="flex items-center gap-2"><input type="checkbox" name="user_ids[]" value="{{ $p->id }}"> {{ $p->name }} ({{ $p->role->name === 'atasan' ? 'atasan' : 'sales' }})</label>
                @endforeach
            </div>
            <button class="px-5 py-2 rounded-full bg-primary text-white text-sm">Kirim kuis</button>
        </form>
        @foreach ($quizzes as $quiz)
            <div class="glass-panel rounded-3xl p-5 text-sm">
                <div class="flex justify-between gap-3">
                    <p class="font-semibold">{{ $quiz->title }} <span class="font-normal text-slate-500">{{ count($quiz->questions) }} soal, {{ $quiz->created_at->translatedFormat('d M Y') }}</span></p>
                    <form method="POST" action="{{ route('admin.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Hapus kuis beserta nilainya?')">@csrf @method('DELETE')<button class="text-red-600">Hapus</button></form>
                </div>
                @foreach ($quiz->users as $u)
                    <p class="mt-1">{{ $u->name }}: {{ $u->pivot->score ?? 'belum dikerjakan' }}</p>
                @endforeach
            </div>
        @endforeach
    </div>
</x-app-layout>
