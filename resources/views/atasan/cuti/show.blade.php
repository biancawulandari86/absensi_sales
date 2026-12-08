<x-app-layout>
    <x-slot name="header">Review Cuti</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <a href="{{ route('atasan.cuti.index') }}" class="text-sm text-primary hover:underline">Kembali ke cuti</a>
        <p class="text-sm text-slate-600 dark:text-slate-300">Saldo {{ $leave->user->name }} tahun {{ $leave->start_date->year }}</p>
        <x-cuti-balances :balances="$balances" />
        <x-leave-detail :leave="$leave">
            @if($leave->isPending())
                <form method="POST" action="{{ route('atasan.cuti.approve', $leave) }}" class="space-y-3">
                    @csrf
                    <x-input-label for="notes" value="Catatan (wajib bila ditolak)" />
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="glass-input w-full">{{ old('notes') }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" />
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary flex-1">Setujui</button>
                        <button type="submit" formaction="{{ route('atasan.cuti.reject', $leave) }}" class="act-btn act-delete flex-1 justify-center">Tolak</button>
                    </div>
                </form>
            @endif
        </x-leave-detail>
    </div>
</x-app-layout>
