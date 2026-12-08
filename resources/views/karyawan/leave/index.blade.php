<x-app-layout>
    <x-slot name="header">Izin Saya</x-slot>
    <div class="flex justify-end mb-4"><a href="{{ route('karyawan.leaves.create') }}" class="btn-primary">Ajukan izin</a></div>
    <x-leave-table :leaves="$leaves" prefix="karyawan" :owner="true" />
    <div class="mt-6">{{ $leaves->links() }}</div>
</x-app-layout>
