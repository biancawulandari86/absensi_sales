<x-app-layout>
    <x-slot name="header">Kuis</x-slot>
    <div class="space-y-4 max-w-3xl mx-auto">
        @if (session('success'))<div class="glass-panel alert tone-success rounded-2xl p-3 text-sm">{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="glass-panel rounded-2xl alert tone-danger p-3 text-sm">{{ $errors->first() }}</div>@endif
<div class="flex gap-2 text-sm"><a href="{{ route('admin.quizzes.index') }}" class="px-4 py-2 rounded-full {{ request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Bikin Kuis</a><a href="{{ route('admin.quizzes.history') }}" class="px-4 py-2 rounded-full {{ !request()->routeIs('admin.quizzes.index') ? 'bg-primary text-white' : 'glass-panel' }}">Riwayat Kuis</a></div>
<div class="glass-panel rounded-3xl p-5 text-sm">
    <p class="text-lg font-semibold">{{ $quiz->title }}</p>
    <p>{{ $quiz->period() }} &middot; {{ $quiz->status() }} &middot; {{ count($quiz->questions) }} soal</p>
</div>
@foreach ($quiz->users as $u)
    <details class="glass-panel rounded-3xl p-5 text-sm">
        <summary>{{ $u->name }}: {{ $u->pivot->score ?? 'belum mengerjakan' }}</summary>
        @php $answers = json_decode($u->pivot->answers ?? '[]', true); @endphp
        @foreach ($quiz->questions as $i => $q)
            <p class="mt-2">{{ $i + 1 }}. {{ $q['q'] }}<br>Jawab: {{ isset($answers[$i]) ? (isset($q['accept']) ? $answers[$i] : ($q['options'][$answers[$i]] ?? '-')) : '-' }} (kunci: {{ isset($q['accept']) ? implode(' / ', $q['accept']) : $q['options'][$q['answer']] }})</p>
        @endforeach
    </details>
@endforeach
<form method="POST" action="{{ route('admin.quizzes.destroy', $quiz) }}" onsubmit="return confirm('Hapus kuis beserta nilainya?')">@csrf @method('DELETE')<button class="text-red-600 text-sm">Hapus kuis</button></form>
    </div>
</x-app-layout>
