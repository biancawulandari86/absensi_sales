<x-app-layout>
    <x-slot name="header">Peta Kunjungan</x-slot>
    <div class="space-y-4">
        <x-visit-tabs :prefix="$prefix" />
        <form method="GET" class="glass-panel rounded-3xl p-4 grid gap-3 grid-cols-2 lg:grid-cols-4 items-end text-sm">
            <label>Sales
                <select name="user_id" class="w-full glass-input">
                    <option value="">Semua sales</option>
                    @foreach ($employees as $emp)
                        <option value="{{ $emp->id }}" @selected((string) request('user_id') === (string) $emp->id)>{{ $emp->name }}</option>
                    @endforeach
                </select>
            </label>
            <label>Dari<input type="date" name="from" value="{{ $from }}" class="w-full glass-input"></label>
            <label>Sampai<input type="date" name="to" value="{{ $to }}" class="w-full glass-input"></label>
            <button class="px-5 py-2 rounded-full bg-primary text-white">Tampilkan</button>
        </form>
        @if ($errors->any())<p class="text-sm text-red-600">{{ $errors->first() }}</p>@endif
        <div class="glass-map rounded-3xl overflow-hidden" style="height: 75vh; min-height: 420px;" data-map="route"
             data-points="{{ $points->toJson() }}" data-line="{{ $from === $to ? '1' : '0' }}"></div>
        <div class="flex flex-wrap gap-3 text-sm">
            @forelse ($legend as $l)
                <span class="glass-panel rounded-full px-3 py-1"><span style="color: {{ $l['color'] }}">&#9679;</span> {{ $l['name'] }} ({{ $l['total'] }})</span>
            @empty
                <span>Tidak ada kunjungan di tanggal ini.</span>
            @endforelse
        </div>
    </div>
</x-app-layout>
