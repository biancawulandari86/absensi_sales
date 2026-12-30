<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4 max-w-3xl mx-auto">
        @if (session('success'))<div class="glass-panel alert tone-success rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl alert tone-danger p-3 text-sm">{{ $errors->first() }}</div>@endif
<div class="flex gap-2 text-sm"><a href="{{ route('quizzes.index') }}" class="px-4 py-2 rounded-full {{ !$history ? 'bg-primary text-white' : 'glass-panel' }}">Kuis Aktif</a><a href="{{ route('quizzes.index', ['tab' => 'riwayat']) }}" class="px-4 py-2 rounded-full {{ $history ? 'bg-primary text-white' : 'glass-panel' }}">Riwayat</a></div>
@forelse ($quizzes as $quiz)
    @php $score = $quiz->users->firstWhere('id', auth()->id())->pivot->score; @endphp
    <a href="{{ route('quizzes.take', $quiz) }}" class="block glass-panel rounded-3xl p-5 text-sm">
        <p class="font-semibold">{{ $quiz->title }}</p>
        <p>{{ $quiz->period() }} &middot; {{ $score !== null ? 'Nilai ' . $score : ($quiz->status() === 'Ditutup' ? 'Tidak dikerjakan' : $quiz->status()) }}</p>
    </a>
@empty
    <div class="glass-panel rounded-3xl p-5 text-sm">{{ $history ? 'Belum ada riwayat.' : 'Tidak ada kuis aktif.' }}</div>
@endforelse
    </div>
</x-app-layout>
