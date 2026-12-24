<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Concerns\NormalizesVisitDate;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use App\Models\Visit;
use App\Services\RouteBuilder;
use Illuminate\Http\Request;

/** Kunjungan tim: hanya bawahan langsung (supervisor_id). */
class VisitController extends Controller
{
    use NormalizesVisitDate;

    public function __construct(protected RouteBuilder $routeBuilder) {}

    public function index(Request $request)
    {
        $request->validate([
            'user_id' => 'nullable|integer',
            'customer_id' => 'nullable|integer',
            'status' => 'nullable|in:ongoing,done',
            'off' => 'nullable|in:1',
            'date' => 'nullable|date',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);
        $this->normalizeVisitDate($request);

        $employees = User::where('supervisor_id', auth()->id())->orderBy('name')->get(['id', 'name', 'employee_id']);
        $ids = $employees->pluck('id');

        $query = Visit::with(['user', 'customer'])->whereIn('user_id', $ids)->orderByDesc('check_in_at');

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('off')) {
            $query->where('is_off_location', true);
        }
        if ($request->filled('date')) {
            $query->whereDate('visit_date', $request->date);
        } else {
            if ($request->filled('from')) {
                $query->whereDate('visit_date', '>=', $request->from);
            }
            if ($request->filled('to')) {
                $query->whereDate('visit_date', '<=', $request->to);
            }
        }

        $summary = Visit::summaryPerUser($query);
        $workMinutes = \App\Models\Attendance::workMinutesPerUser(
            $summary->keys()->all(),
            $request->input('date') ?: $request->input('from'),
            $request->input('date') ?: $request->input('to'),
        );
        $visits = $query->paginate(20)->withQueryString();

        $route = null;
        if ($request->filled('user_id') && $request->filled('date') && $ids->contains((int) $request->user_id)) {
            $route = $this->routeBuilder->forDay((int) $request->user_id, $request->date);
        }

        if (! $route && $request->filled('date') && ! $request->filled('user_id')) {
            $route = $this->routeBuilder->forDayMany($employees, $request->date);
        }

        $customers = Customer::whereIn('user_id', $ids)->orderBy('name')->get(['id', 'name', 'company']);
        $prefix = 'atasan';

        return view('visits.manage', compact('visits', 'route', 'employees', 'customers', 'prefix', 'summary', 'workMinutes'));
    }

    public function show(Visit $visit)
    {
        $visit->load(['user', 'customer']);
        abort_unless($visit->user && $visit->user->supervisor_id === auth()->id(), 403);
        $prefix = 'atasan';

        return view('visits.detail', compact('visit', 'prefix'));
    }
}
