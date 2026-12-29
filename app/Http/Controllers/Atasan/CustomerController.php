<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Customer milik bawahan langsung (users.supervisor_id = atasan login).
 * Read-only. Customer pool (user_id NULL) dan milik sales koordinator lain tidak tampil.
 * Pemetaan koordinator <-> sales diatur admin di User (field Supervisor).
 */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
            'user_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ]);

        $employees = $this->team();
        $ids = $employees->pluck('id');

        $query = Customer::with('owner')->withCount(['visits', 'addresses'])->whereIn('user_id', $ids);

        if ($request->filled('q')) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $request->q) . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'ilike', $like)
                  ->orWhere('company', 'ilike', $like)
                  ->orWhere('address', 'ilike', $like);
            });
        }
        if ($request->filled('user_id') && $ids->contains((int) $request->user_id)) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('status')) {
            $query->where('is_active', $request->status === 'active');
        }

        $customers = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('atasan.customers.index', compact('customers', 'employees'));
    }

    public function show(Customer $customer)
    {
        abort_unless($customer->user_id && $this->team()->contains('id', $customer->user_id), 403);

        $customer->load('owner');
        $visits = $customer->visits()->with('user')->latest('check_in_at')->take(30)->get();

        return view('atasan.customers.show', compact('customer', 'visits'));
    }

    protected function team()
    {
        return User::where('supervisor_id', auth()->id())->orderBy('name')->get(['id', 'name', 'employee_id']);
    }
}
