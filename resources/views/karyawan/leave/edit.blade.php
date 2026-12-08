<x-app-layout>
    <x-slot name="header">Ubah Izin</x-slot>
    <div class="max-w-2xl mx-auto">
        @include('karyawan.leave._form', ['leave' => $leave])
    </div>
</x-app-layout>
