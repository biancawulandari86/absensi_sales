<x-app-layout>
    <x-slot name="header">Tambah Customer</x-slot>

    <div class="max-w-3xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        @include('customers._form', ['customer' => null, 'action' => route('karyawan.customers.store'), 'method' => 'POST'])
    </div>
</x-app-layout>
