<x-app-layout>
    <x-slot name="header">Review Izin</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <a href="{{ route('atasan.leaves.index') }}" class="text-sm text-primary hover:underline">Kembali ke izin</a>
        <x-leave-detail :leave="$leave">
            @if($leave->isPending())
                <form method="POST" action="{{ route('atasan.leaves.approve', $leave) }}" class="space-y-3">
                    @csrf
                    <x-input-label for="notes" value="Catatan (wajib bila ditolak)" />
                    <textarea id="notes" name="notes" rows="3" maxlength="500" class="glass-input w-full">{{ old('notes') }}</textarea>
                    <x-input-error :messages="$errors->get('notes')" />
                    <div class="flex gap-3">
                        <button type="submit" class="btn-primary flex-1">Setujui</button>
                        <button type="submit" formaction="{{ route('atasan.leaves.reject', $leave) }}" class="act-btn act-delete flex-1 justify-center">Tolak</button>
                    </div>
                </form>
            @endif
        </x-leave-detail>
    </div>
</x-app-layout>
