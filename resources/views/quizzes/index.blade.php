<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4">
        @if (session('success'))<div class="glass-panel rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl p-3 text-sm text-red-600">{{ $errors->first() }}</div>@endif
        @forelse ($quizzes as $quiz)
            @php $score = $quiz->users->firstWhere('id', auth()->id())->pivot->score; @endphp
            <div class="glass-panel rounded-3xl p-5">
                <p class="font-semibold">{{ $quiz->title }}</p>
                @if ($score !== null)
                    <p class="text-sm">Sudah dikerjakan. Nilai: {{ $score }}</p>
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
                        <button class="px-5 py-2 rounded-full bg-primary text-white">Kirim jawaban</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="glass-panel rounded-3xl p-5 text-sm">Belum ada kuis.</div>
        @endforelse
    </div>
</x-app-layout>
