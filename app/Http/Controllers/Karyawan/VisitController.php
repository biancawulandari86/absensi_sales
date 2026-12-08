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
        $request->validate(['date' => 'nullable|date']);
        $date = $request->filled('date') ? Carbon::parse($request->date)->toDateString() : Carbon::today()->toDateString();

        $visits = Visit::with('customer')
            ->where('user_id', $user->id)
            ->whereDate('visit_date', $date)
            ->orderBy('check_in_at')
            ->get();

        $route = $this->routeBuilder->forDay($user->id, $date);

        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', Carbon::today())->first();
        $ongoing = Visit::with('customer')->where('user_id', $user->id)->where('status', 'ongoing')->first();
        $isToday = $date === Carbon::today()->toDateString();
        $canStart = $isToday && $attendance && $attendance->check_in && !$attendance->check_out && !$ongoing;

        return view('karyawan.visits.index', compact('visits', 'route', 'date', 'attendance', 'ongoing', 'canStart', 'isToday'));
    }

    public function create(Request $request)
    {
        $user = auth()->user();

        $attendance = Attendance::where('user_id', $user->id)->whereDate('date', Carbon::today())->first();
        if (!$attendance || !$attendance->check_in || $attendance->check_out) {
            return redirect()->route('karyawan.attendance.index')->with('error', 'Check-in kerja dulu (dan belum check-out) sebelum mulai kunjungan.');
        }

        if (Visit::where('user_id', $user->id)->where('status', 'ongoing')->exists()) {
            return redirect()->route('karyawan.visits.index')->with('error', 'Masih ada kunjungan berjalan. Check-out kunjungan itu dulu.');
        }

        $customers = Customer::forSales($user->id)->where('is_active', true)->orderBy('name')->get();
        $selected = $request->integer('customer') ?: null;

        $radius = (int) \App\Models\Setting::get('visit_radius', 300);

        return view('karyawan.visits.create', compact('customers', 'selected', 'radius'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => 'required|integer|exists:customers,id',
            'purpose' => 'required|in:' . implode(',', array_keys(Visit::PURPOSES)),
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric|min:0',
            'photo_data' => 'required|string|max:3500000',
            'photo_stamped' => 'nullable|string|max:3500000',
            'address' => 'nullable|string|max:1000',
        ]);

        $customer = Customer::forSales(auth()->id())->where('is_active', true)->find($data['customer_id']);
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

        return redirect()->route('karyawan.visits.index')->with('success', $msg);
    }

    public function show(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);
        $visit->load('customer');

        $prefix = 'karyawan';

        return view('visits.detail', compact('visit', 'prefix'));
    }

    public function checkOutForm(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        if (!$visit->isOngoing()) {
            return redirect()->route('karyawan.visits.index')->with('error', 'Kunjungan ini sudah selesai.');
        }

        $visit->load('customer');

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

        return redirect()->route('karyawan.visits.index')->with('success', $result['message']);
    }

    public function closeForm(Visit $visit)
    {
        abort_unless($visit->user_id === auth()->id(), 403);

        if (!$visit->isOngoing()) {
            return redirect()->route('karyawan.visits.index')->with('error', 'Kunjungan ini sudah selesai.');
        }

        $visit->load('customer');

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

        return redirect()->route('karyawan.visits.index')->with('success', $result['message']);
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
