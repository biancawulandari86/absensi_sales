<x-app-layout>
    <x-slot name="header">Tambah Customer</x-slot>

    <div class="max-w-3xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        @include('customers._form', ['customer' => null, 'action' => route('admin.customers.store'), 'method' => 'POST', 'prefix' => 'admin', 'owners' => $owners])
    </div>
</x-app-layout>
