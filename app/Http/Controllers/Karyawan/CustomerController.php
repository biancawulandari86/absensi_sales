<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::forSales(auth()->id())->withCount(['visits', 'addresses']);

        if ($request->filled('q')) {
            // ilike: Postgres case-sensitive untuk LIKE biasa
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->q) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'ilike', $like)
                  ->orWhere('company', 'ilike', $like)
                  ->orWhere('address', 'ilike', $like);
            });
        }

        $customers = $query->orderBy('name')->paginate(15)->withQueryString();

        // Status tombol Kunjungan: ok | need_checkin | checked_out
        $att = \App\Models\Attendance::where('user_id', auth()->id())->whereDate('date', \Carbon\Carbon::today())->first();
        $visitState = (!$att || !$att->check_in) ? 'need_checkin' : ($att->check_out ? 'checked_out' : 'ok');

        return view('karyawan.customers.index', compact('customers', 'visitState'));
    }

    public function create()
    {
        return view('karyawan.customers.create');
    }

    public function store(Request $request)
    {
        $customer = Customer::create($this->validated($request) + ['user_id' => auth()->id()]);

        AuditLog::log('customer_created', 'Customer', $customer->id, null, $customer->toArray());

        return redirect()->route('karyawan.customers.show', $customer)->with('success', 'Customer ditambahkan');
    }

    public function show(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        $visits = $customer->visits()->where('user_id', auth()->id())->latest('check_in_at')->take(20)->get();

        return view('karyawan.customers.show', compact('customer', 'visits'));
    }

    public function edit(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        return view('karyawan.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $this->authorizeCustomer($customer);

        $old = $customer->toArray();
        $customer->update($this->validated($request));

        AuditLog::log('customer_updated', 'Customer', $customer->id, $old, $customer->toArray());

        return redirect()->route('karyawan.customers.show', $customer)->with('success', 'Customer diperbarui');
    }

    public function destroy(Customer $customer)
    {
        $this->authorizeCustomer($customer);

        if ($customer->visits()->exists()) {
            return back()->with('error', 'Customer sudah punya riwayat kunjungan, tidak bisa dihapus. Nonaktifkan saja lewat Edit.');
        }

        AuditLog::log('customer_deleted', 'Customer', $customer->id, $customer->toArray(), null);
        $customer->delete();

        return redirect()->route('karyawan.customers.index')->with('success', 'Customer dihapus');
    }

    protected function validated(Request $request): array
    {
        $data = $request->validate([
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

        $data = array_merge($data, \App\Support\Wilayah::resolve($data));
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }

    /** Sales hanya boleh ubah customer miliknya atau customer pool (tanpa pemilik). */
    protected function authorizeCustomer(Customer $customer): void
    {
        if ($customer->user_id !== null && $customer->user_id !== auth()->id()) {
            abort(403);
        }
    }
}
