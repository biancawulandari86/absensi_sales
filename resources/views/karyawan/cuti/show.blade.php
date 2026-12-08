<x-app-layout>
    <x-slot name="header">Detail Cuti</x-slot>
    <div class="max-w-3xl mx-auto space-y-4">
        <a href="{{ route('karyawan.cuti.index') }}" class="text-sm text-primary hover:underline">Kembali ke cuti</a>
        <x-leave-detail :leave="$leave">
            @if($leave->isPending())
                <form id="del-cuti" action="{{ route('karyawan.cuti.destroy', $leave) }}" method="POST">
                    @csrf @method('DELETE')
                    <button type="button" class="act-btn act-delete" onclick="confirmDelete('del-cuti', 'Hapus cuti?', 'Pengajuan ini akan dihapus.')">Hapus</button>
                </form>
            @endif
        </x-leave-detail>
    </div>
</x-app-layout>
