<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Customer;
use App\Models\Visit;
use App\Services\RouteBuilder;
use App\Services\VisitService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class VisitController extends Controller
{
    public function __construct(
        protected VisitService $visitService,
        protected RouteBuilder $routeBuilder
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        $request->validate([
            'date' => 'nullable|date',
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
            'customer_id' => 'nullable|integer',
            'purpose' => 'nullable|in:' . implode(',', array_keys(Visit::PURPOSES)),
            'status' => 'nullable|in:ongoing,done',
            'flag' => 'nullable|in:off,forgot',
        ]);

        // Default = hari ini. Param lama `date` (dari link laporan) = satu hari.
        $today = Carbon::today()->toDateString();
        $from = $request->filled('from') ? Carbon::parse($request->from)->toDateString()
            : ($request->filled('date') ? Carbon::parse($request->date)->toDateString() : $today);
        $to = $request->filled('to') ? Carbon::parse($request->to)->toDateString() : $from;
        $single = $from === $to;

        $query = Visit::with('customer')
            ->where('user_id', $user->id)
            ->whereDate('visit_date', '>=', $from)
            ->whereDate('visit_date', '<=', $to);
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }
        if ($request->filled('purpose')) {
            $query->where('purpose', $request->purpose);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->input('flag') === 'off') {
            $query->where('is_off_location', true);
        } elseif ($request->input('flag') === 'forgot') {
            $query->whereNotNull('close_type');
        }

        $visits = (clone $query)->orderByDesc('check_in_at')->paginate(20)->withQueryString();

        $route = $single
            ? $this->routeBuilder->forDay($user->id, $from)
            : $this->routeBuilder->forVisits((clone $query)->orderBy('check_in_at')->limit(300)->get());

        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', Carbon::today())->first();
        $ongoing = Visit::with('customer')->where('user_id', $user->id)->where('status', 'ongoing')->first();
        $canStart = $attendance && $attendance->check_in && !$attendance->check_out && !$ongoing;

        $customers = Customer::visitableBy($user)->orderBy('name')->get();
        $filtered = $request->hasAny(['customer_id', 'purpose', 'status', 'flag']) || $from !== $today || !$single;

        return view('karyawan.visits.index', compact('visits', 'route', 'from', 'to', 'single', 'ongoing', 'canStart', 'customers', 'filtered', 'today'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();

        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', Carbon::today())->first();
        if (!$attendance || !$attendance->check_in) {
            return redirect()->route(my_route_name('attendance.index'))
                ->with('error', 'Kamu belum check-in kerja hari ini. Check-in dulu, baru bisa mulai kunjungan.')
                ->with('error_action', [
                    'label' => 'Check-in kerja sekarang',
                    'url' => route(my_route_name('attendance.check-in'), array_filter(['customer' => $request->integer('customer') ?: null])),
                ]);
        }
        if ($attendance->check_out) {
            return redirect()->route(my_route_name('attendance.index'))->with('error', 'Kamu sudah check-out kerja hari ini, jadi tidak bisa mulai kunjungan baru.');
        }

        if (Visit::where('user_id', $user->id)->where('status', 'ongoing')->exists()) {
            return redirect()->route(my_route_name('visits.index'))->with('error', 'Masih ada kunjungan berjalan. Check-out kunjungan itu dulu.');
        }

        $customers = Customer::visitableBy($user)->where('is_active', true)->with('addresses')->orderBy('name')->get();
        $selected = $request->integer('customer') ?: null;
        $selectedAddress = $request->integer('address') ?: null;

        $radius = (int) \App\Models\Setting::get('visit_radius', 300);

        return view('karyawan.visits.create', compact('customers', 'selected', 'selectedAddress', 'radius'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'customer_address_id' => 'nullable|integer',
            'purpose' => 'required|in:' . implode(',', array_keys(Visit::PURPOSES)),
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric|min:0',
            'photo_data' => 'required|string|max:3500000',
            'photo_stamped' => 'nullable|string|max:3500000',
            'address' => 'nullable|string|max:1000',
        ]);

        $customer = Customer::visitableBy(auth()->user())->where('is_active', true)->with('addresses')->find($data['customer_id']);
        if (!$customer) {
            return back()->withInput($request->except('photo_data', 'photo_stamped'))->with('error', 'Customer tidak ditemukan atau tidak aktif.');
        }

        try {
            $result = $this->visitService->start(auth()->user(), $customer, $data);
        } catch (\Throwable $e) {
            return $this->failed('Visit check-in', $e, $request);
        }

        if (!$result['success']) {
            return back()->withInput($request->except('photo_data', 'photo_stamped'))->with('error', $result['message']);
        }

        $msg = $result['message'] . ($result['off_location'] ? ' (ditandai di luar radius customer)' : '');

        return redirect()->route(my_route_name('visits.index'))->with('success', $msg);
    }

    public function show(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);
        $visit->load(['customer', 'customerAddress']);

        $prefix = my_route_prefix();

        return view('visits.detail', compact('visit', 'prefix'));
    }

    public function checkOutForm(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        if (!$visit->isOngoing()) {
            return redirect()->route(my_route_name('visits.index'))->with('error', 'Kunjungan ini sudah selesai.');
        }

        $visit->load(['customer', 'customerAddress']);

        $radius = (int) \App\Models\Setting::get('visit_radius', 300);

        return view('karyawan.visits.check-out', compact('visit', 'radius'));
    }

    public function checkOut(Request $request, Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        $data = $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric|min:0',
            'photo_data' => 'required|string|max:3500000',
            'photo_stamped' => 'nullable|string|max:3500000',
            'address' => 'nullable|string|max:1000',
            'notes' => 'nullable|string|max:2000',
        ]);

        try {
            $result = $this->visitService->finish(auth()->user(), $visit, $data);
        } catch (\Throwable $e) {
            return $this->failed('Visit check-out', $e, $request);
        }

        if (!$result['success']) {
            return back()->withInput($request->except('photo_data', 'photo_stamped'))->with('error', $result['message']);
        }

        return redirect()->route(my_route_name('visits.index'))->with('success', $result['message']);
    }

    public function closeForm(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        if (!$visit->isOngoing()) {
            return redirect()->route(my_route_name('visits.index'))->with('error', 'Kunjungan ini sudah selesai.');
        }

        $visit->load(['customer', 'customerAddress']);

        return view('karyawan.visits.close', compact('visit'));
    }

    public function close(Request $request, Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        $data = $request->validate([
            'end_date' => 'required|date_format:Y-m-d',
            'end_time' => 'required|date_format:H:i',
            'reason' => 'required|string|min:5|max:500',
            'notes' => 'nullable|string|max:2000',
        ]);
        $data['end_at'] = $data['end_date'] . ' ' . $data['end_time'];

        $result = $this->visitService->forceClose(auth()->user(), $visit, $data);

        if (!$result['success']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route(my_route_name('visits.index'))->with('success', $result['message']);
    }

    protected function failed(string $what, \Throwable $e, Request $request)
    {
        Log::error($what . ' gagal: ' . $e->getMessage(), [
            'user_id' => auth()->id(),
            'exception' => get_class($e),
            'file' => $e->getFile() . ':' . $e->getLine(),
        ]);

        return back()
            ->withInput($request->except('photo_data', 'photo_stamped'))
            ->with('error', 'Proses gagal. Coba lagi. Jika berulang, hubungi admin.' . (config('app.debug') ? ' [' . class_basename($e) . ': ' . Str::limit($e->getMessage(), 300) . ']' : ''));
    }
}
