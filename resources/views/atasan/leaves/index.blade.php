<x-app-layout>
    <x-slot name="header">Pengajuan Izin</x-slot>
    <x-request-filter :employees="$employees" :show-type="true" />
    <x-leave-table :leaves="$leaves" prefix="atasan" />
    <div class="mt-6">{{ $leaves->links() }}</div>
</x-app-layout>
