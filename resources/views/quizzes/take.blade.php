<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4 max-w-3xl mx-auto">
        @if (session('success'))<div class="glass-panel alert tone-success rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl alert tone-danger p-3 text-sm">{{ $errors->first() }}</div>@endif
<a href="{{ route('quizzes.index') }}" class="text-sm">&lsaquo; Kembali</a>
<div class="glass-panel rounded-3xl p-5">
    <p class="text-lg font-semibold">{{ $quiz->title }}</p>
    <p class="text-sm">{{ $quiz->period() }}</p>
    @if ($score !== null)
        <p class="mt-2">Sudah dikerjakan. Nilai: {{ $score }}</p>
    @elseif ($quiz->status() !== 'Dibuka')
        <p class="mt-2">{{ $quiz->status() }}.</p>
    @else
        <form method="POST" action="{{ route('quizzes.submit', $quiz) }}" class="mt-3 space-y-4 text-sm">
                        @csrf
                        @foreach ($quiz->questions as $i => $q)
                            <fieldset class="space-y-1">
                                <legend class="font-medium">{{ $i + 1 }}. {{ $q['q'] }}</legend>
                                @if (isset($q['accept']))
                                    <input type="text" name="answers[{{ $i }}]" value="{{ old('answers.' . $i) }}" maxlength="255" required placeholder="Jawaban" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-transparent">
                                @else
                                    @foreach ($q['options'] as $j => $option)
                                        <label class="flex items-center gap-2"><input type="radio" name="answers[{{ $i }}]" value="{{ $j }}" required> {{ chr(65 + $j) }}. {{ $option }}</label>
                                    @endforeach
                                @endif
                            </fieldset>
                        @endforeach
                        <button class="thumb-action px-5 py-2 rounded-full bg-primary text-white">Kirim jawaban</button>
                    </form>
    @endif
</div>
    </div>
</x-app-layout>
