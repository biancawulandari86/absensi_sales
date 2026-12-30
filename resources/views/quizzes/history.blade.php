<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4 max-w-3xl mx-auto">
        @if (session('success'))<div class="glass-panel alert tone-success rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl alert tone-danger p-3 text-sm">{{ $errors->first() }}</div>@endif
<div class="flex gap-2 text-sm"><a href="{{ route('admin.quizzes.index') }}" class="px-4 py-2 rounded-full {{ request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Bikin Kuis</a><a href="{{ route('admin.quizzes.history') }}" class="px-4 py-2 rounded-full {{ !request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Riwayat Kuis</a></div>
@forelse ($quizzes as $quiz)
    <a href="{{ route('admin.quizzes.show', $quiz) }}" class="block glass-panel rounded-3xl p-5 text-sm">
        <p class="font-semibold">{{ $quiz->title }}</p>
        <p>{{ $quiz->period() }} &middot; {{ $quiz->status() }} &middot; {{ $quiz->users->whereNotNull('pivot.score')->count() }}/{{ $quiz->users->count() }} mengerjakan</p>
    </a>
@empty
    <div class="glass-panel rounded-3xl p-5 text-sm">Belum ada kuis.</div>
@endforelse
{{ $quizzes->links() }}
    </div>
</x-app-layout>
