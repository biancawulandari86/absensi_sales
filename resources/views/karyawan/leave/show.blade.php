<x-app-layout>
    <x-slot name="header">Detail Izin</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <a href="{{ route('karyawan.leaves.index') }}" class="text-sm text-primary hover:underline">Kembali ke izin</a>
        <x-leave-detail :leave="$leave">
            @if($leave->isPending())
                <div class="flex gap-3">
                    <a href="{{ route('karyawan.leaves.edit', $leave) }}" class="act-btn act-edit">Ubah</a>
                    <form id="del-leave" action="{{ route('karyawan.leaves.destroy', $leave) }}" method="POST">
                        @csrf @method('DELETE')
                        <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-leave', 'Hapus izin?', 'Pengajuan ini akan dihapus.')">Hapus</button>
                    </form>
                </div>
            @endif
        </x-leave-detail>
    </div>
</x-app-layout>
