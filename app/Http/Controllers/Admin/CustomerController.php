<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('owner')->withCount(['visits', 'addresses']);

        if ($request->filled('q')) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->q) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'ilike', $like)
                  ->orWhere('company', 'ilike', $like)
                  ->orWhere('address', 'ilike', $like);
            });
        }
        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $customers = $query->orderBy('name')->paginate(20)->withQueryString();
        $employees = $this->employees();

        return view('admin.customers.index', compact('customers', 'employees'));
    }

    public function show(Customer $customer)
    {
        $customer->load('owner');
        $visits = $customer->visits()->with('user')->latest('check_in_at')->take(30)->get();

        return view('admin.customers.show', compact('customer', 'visits'));
    }

    public function create()
    {
        return view('admin.customers.create', ['owners' => $this->employees()]);
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request));
        AuditLog::log('customer_created', 'Customer', $customer->id, null, $customer->toArray());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer ditambahkan');
    }

    public function edit(Customer $customer)
    {
        return view('admin.customers.edit', ['customer' => $customer, 'owners' => $this->employees()]);
    }

    public function update(Request $request, Customer $customer)
    {
        $old = $customer->toArray();
        $customer->update($this->validated($request));
        AuditLog::log('customer_updated', 'Customer', $customer->id, $old, $customer->toArray());

        return redirect()->route('admin.customers.show', $customer)->with('success', 'Customer diperbarui');
    }

    public function destroy(Customer $customer)
    {
        if ($customer->visits()->exists()) {
            return back()->with('error', 'Customer sudah punya riwayat kunjungan, tidak bisa dihapus. Nonaktifkan lewat Edit.');
        }

        AuditLog::log('customer_deleted', 'Customer', $customer->id, $customer->toArray(), null);
        $customer->delete();

        return redirect()->route('admin.customers.index')->with('success', 'Customer dihapus');
    }

    protected function employees()
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'karyawan'))->orderBy('name')->get(['id', 'name', 'employee_id']);
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
            'user_id' => 'nullable|integer|exists:users,id',
            'name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'pic_name' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:1000',
            'province_code' => 'nullable|string|max:13',
            'regency_code' => 'nullable|string|max:13',
            'district_code' => 'nullable|string|max:13',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180|required_with:latitude',
            'notes' => 'nullable|string|max:2000',
        ]);

        $data['user_id'] = $request->filled('user_id') ? (int) $request->user_id : null;
        $data = array_merge($data, \App\Support\Wilayah::resolve($data));
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
