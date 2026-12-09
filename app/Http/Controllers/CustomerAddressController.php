<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Support\Wilayah;
use Illuminate\Http\Request;

/**
 * Alamat tambahan customer (1 customer bisa banyak alamat: cabang, gudang, dst). Alamat utama tetap di Customer.
 * Dipakai Admin (semua customer) dan Sales (customer miliknya + pool); peran dibaca dari awalan nama rute.
 */
class CustomerAddressController extends Controller
{
    public function create(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        return view('customers.address-form', [
            'customer' => $customer,
            'address' => null,
            'prefix' => $this->prefix(),
            'action' => route($this->prefix() . '.customers.addresses.store', $customer),
            'method' => 'POST',
        ]);
    }

    public function store(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($customer);

        $address = $customer->addresses()->create($this->validated($request));

        AuditLog::log('customer_address_created', 'CustomerAddress', $address->id, null, $address->toArray());

        return redirect()->route($this->prefix() . '.customers.show', $customer)->with('success', 'Alamat ditambahkan');
    }

    public function edit(Customer $customer, CustomerAddress $address)
    {
        $this->authorizeAddress($customer, $address);

        return view('customers.address-form', [
            'customer' => $customer,
            'address' => $address,
            'prefix' => $this->prefix(),
            'action' => route($this->prefix() . '.customers.addresses.update', [$customer, $address]),
            'method' => 'PUT',
        ]);
    }

    public function update(Request $request, Customer $customer, CustomerAddress $address)
    {
        $this->authorizeAddress($customer, $address);

        $old = $address->toArray();
        $address->update($this->validated($request));

        AuditLog::log('customer_address_updated', 'CustomerAddress', $address->id, $old, $address->toArray());

        return redirect()->route($this->prefix() . '.customers.show', $customer)->with('success', 'Alamat diperbarui');
    }

    public function destroy(Customer $customer, CustomerAddress $address)
    {
        $this->authorizeAddress($customer, $address);

        if ($address->visits()->exists()) {
            return back()->with('error', 'Alamat sudah punya riwayat kunjungan, tidak bisa dihapus. Nonaktifkan saja lewat Edit.');
        }

        AuditLog::log('customer_address_deleted', 'CustomerAddress', $address->id, $address->toArray(), null);
        $address->delete();

        return redirect()->route($this->prefix() . '.customers.show', $customer)->with('success', 'Alamat dihapus');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'label' => 'required|string|max:100',
            'address' => 'nullable|string|max:1000',
            'province_code' => 'nullable|string|max:13',
            'regency_code' => 'nullable|string|max:13',
            'district_code' => 'nullable|string|max:13',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'notes' => 'nullable|string|max:2000',
        ]);

        $data = array_merge($data, Wilayah::resolve($data));
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    /** 'admin' atau 'karyawan' dari nama rute aktif. */
    protected function prefix(): string
    {
        return str_starts_with((string) optional(request()->route())->getName(), 'admin.') ? 'admin' : 'karyawan';
    }

    /** Admin: semua customer. Sales: hanya customer miliknya atau pool (sama seperti ubah customer). */
    protected function authorizeCustomer(Customer $customer): void
    {
        if ($this->prefix() === 'karyawan' && $customer->user_id !== null && $customer->user_id !== auth()->id()) {
            abort(403);
        }
    }

    protected function authorizeAddress(Customer $customer, CustomerAddress $address): void
    {
        $this->authorizeCustomer($customer);
        abort_unless($address->customer_id === $customer->id, 404);
    }
}
