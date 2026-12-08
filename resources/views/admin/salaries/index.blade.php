<x-app-layout>
    <x-slot name="header">Pengaturan Gaji</x-slot>
    <div class="max-w-5xl mx-auto space-y-4">
        <p class="text-sm text-slate-500 dark:text-slate-400">Nilai dalam rupiah. Berlaku saat payroll di-generate.</p>
        @if($errors->any())
            <x-input-error :messages="$errors->all()" />
        @endif
        <form method="POST" action="{{ route('admin.salaries.period') }}" class="glass-panel liquid-card rounded-3xl p-6">
            @csrf @method('PUT')
            <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">Periode payroll</h3>
            <div class="flex flex-wrap items-end gap-3">
                <label class="text-xs text-slate-500 dark:text-slate-400">Tanggal mulai (1-28)
                    <input type="number" name="payroll_start_day" value="{{ $startDay }}" min="1" max="28" required class="glass-input w-full mt-1">
                </label>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-3">Periode bulan ini: {{ $range }}</p>
        </form>
        @forelse($users as $user)
            <form method="POST" action="{{ route('admin.salaries.update', $user) }}" class="glass-panel liquid-card rounded-3xl p-6">
                @csrf @method('PUT')
                <h3 class="text-base font-medium text-slate-800 dark:text-white mb-3">{{ $user->name }} <span class="text-xs text-slate-500">{{ $user->employee_id }}</span></h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                    @foreach($fields as $name => $label)
                        <label class="text-xs text-slate-500 dark:text-slate-400">{{ $label }}
                            <input type="number" name="{{ $name }}" value="{{ (float) $user->$name }}" min="0" step="any" required class="glass-input w-full mt-1">
                        </label>
                    @endforeach
                </div>
                <div class="flex justify-end mt-4"><button type="submit" class="btn-primary">Simpan</button></div>
            </form>
        @empty
            <p class="text-sm text-slate-500">Belum ada sales atau atasan.</p>
        @endforelse
    </div>
</x-app-layout>
