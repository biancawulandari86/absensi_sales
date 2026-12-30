<x-app-layout>
    <x-slot name="header">Ajukan Cuti</x-slot>
    <div class="max-w-2xl mx-auto">
        <x-cuti-balances :balances="$balances" />
        <form action="{{ route('karyawan.cuti.store') }}" method="POST" class="glass-panel liquid-card rounded-3xl p-6 space-y-4"
              x-data="{ sel: '{{ old('leave_type_id') }}', types: @js($types->mapWithKeys(fn ($t) => [$t->id => ['quota' => $t->quotaLabel()]])) }">
            @csrf
            <div>
                <x-input-label for="leave_type_id" value="Jenis cuti" />
                <select id="leave_type_id" name="leave_type_id" x-model="sel" required class="glass-input w-full mt-1 dark:[color-scheme:dark]">
                    <option value="" class="dark:bg-slate-800">Pilih jenis cuti</option>
                    @foreach($types as $t)
                        <option value="{{ $t->id }}" class="dark:bg-slate-800">{{ $t->name }}</option>
                    @endforeach
                </select>
                <p x-show="sel && types[sel]" class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Kuota: <span x-text="sel && types[sel] ? types[sel].quota : ''"></span>
                </p>
                <x-input-error :messages="$errors->get('leave_type_id')" />
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                @foreach(['start_date' => 'Mulai', 'end_date' => 'Selesai'] as $name => $label)
                    <div>
                        <x-input-label :for="$name" :value="$label" />
                        <input type="date" id="{{ $name }}" name="{{ $name }}" value="{{ old($name) }}" required class="glass-input w-full mt-1">
                        <x-input-error :messages="$errors->get($name)" />
                    </div>
                @endforeach
            </div>
            <p class="text-xs text-slate-500 dark:text-slate-400">Yang dihitung hanya hari kerja Senin-Jumat. Tidak boleh lintas tahun.</p>
            <div>
                <x-input-label for="reason" value="Alasan" />
                <textarea id="reason" name="reason" rows="4" maxlength="500" required class="glass-input w-full mt-1">{{ old('reason') }}</textarea>
                <x-input-error :messages="$errors->get('reason')" />
            </div>
            <div class="flex justify-end gap-3">
                <a href="{{ route('karyawan.cuti.index') }}" class="btn-glass glass-panel">Batal</a>
                <button type="submit" class="thumb-action btn-primary">Ajukan cuti</button>
            </div>
        </form>
    </div>
</x-app-layout>
