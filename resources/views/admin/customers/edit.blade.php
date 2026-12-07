<x-app-layout>
    <x-slot name="header">Edit Customer</x-slot>

    <div class="max-w-3xl mx-auto glass-panel liquid-card rounded-3xl p-6">
        @include('customers._form', ['customer' => $customer, 'action' => route('admin.customers.update', $customer), 'method' => 'PUT', 'prefix' => 'admin', 'owners' => $owners])
    </div>
</x-app-layout>
