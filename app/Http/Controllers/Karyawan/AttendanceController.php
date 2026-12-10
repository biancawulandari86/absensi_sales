<?php

namespace App\Http\Controllers\Karyawan;

use App\Http\Controllers\Controller;
use App\Services\AttendanceService;
use App\Models\Attendance;
use App\Models\Customer;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AttendanceController extends Controller
{
    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    public function index()
    {
        $user = auth()->user();
        $today = Carbon::today();

        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', $today)
            ->first();

        $canCheckIn = !$todayAttendance || !$todayAttendance->check_in;
        $canCheckOut = $todayAttendance && $todayAttendance->check_in && !$todayAttendance->check_out;

        $todayLeave = \App\Models\Leave::approvedMap([$user->id], $today, $today)[$user->id][$today->toDateString()] ?? null;

        return view('karyawan.attendance.index', compact(
            'todayLeave',
            'todayAttendance',
            'canCheckIn',
            'canCheckOut'
        ));
    }

    public function checkInForm(Request $request)
    {
        $customers = Customer::visitableBy(auth()->user())->where('is_active', true)->orderBy('name')->get();
        // ?customer=ID dari tombol Kunjungan / popup: kunjungan pertama langsung terpilih
        $preselect = $customers->contains('id', $request->integer('customer')) ? $request->integer('customer') : null;

        return view('karyawan.attendance.check-in', compact('customers', 'preselect'));
    }

    public function checkIn(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric|min:0',
            'photo_data' => 'required|string|max:3500000', // Base64 foto mentah dari kamera live
            'photo_stamped' => 'nullable|string|max:3500000', // Foto bercap dari browser (cadangan bila GD server tidak ada)
            'address' => 'nullable|string|max:1000',
            'first_customer_id' => 'nullable|integer',
        ]);

        try {
            $result = $this->attendanceService->checkIn(auth()->user(), $request->all());
        } catch (\Throwable $e) {
            // Tulis penyebab asli ke log (Vercel > Logs), jangan tampilkan detail ke user
            Log::error('Attendance checkIn gagal: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return back()
                ->withInput($request->except('photo_data', 'photo_stamped'))
                ->with('error', 'Absen gagal diproses. Coba lagi. Jika berulang, hubungi admin.' . (config('app.debug') ? ' [' . class_basename($e) . ': ' . \Illuminate\Support\Str::limit($e->getMessage(), 300) . ']' : ''));
        }

        if ($result['success']) {
            // Sales pilih customer tujuan pertama: langsung ke form mulai kunjungan (customer terpilih)
            if ($request->filled('first_customer_id')) {
                $customer = Customer::visitableBy(auth()->user())->where('is_active', true)->find($request->first_customer_id);
                if ($customer) {
                    return redirect()
                        ->route(my_route_name('visits.create'), ['customer' => $customer->id])
                        ->with('success', $result['message'] . ' Lanjut mulai kunjungan ke ' . $customer->label . '.');
                }
            }

            return redirect()
                ->route(my_route_name('attendance.index'))
                ->with('success', $result['message']);
        }

        return back()
            ->withInput()
            ->with('error', $result['message']);
    }

    public function checkOutForm()
    {
        $user = auth()->user();
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereDate('date', Carbon::today())
            ->first();

        if (!$todayAttendance || !$todayAttendance->check_in) {
            return redirect()
                ->route(my_route_name('attendance.index'))
                ->with('error', 'Anda belum mulai kerja hari ini');
        }

        if ($todayAttendance->check_out) {
            return redirect()
                ->route(my_route_name('attendance.index'))
                ->with('error', 'Anda sudah selesai kerja hari ini');
        }

        return view('karyawan.attendance.check-out', compact('todayAttendance'));
    }

    public function checkOut(Request $request)
    {
        $request->validate([
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'accuracy' => 'nullable|numeric|min:0',
            'photo_data' => 'required|string|max:3500000', // Base64 foto mentah dari kamera live
            'photo_stamped' => 'nullable|string|max:3500000', // Foto bercap dari browser (cadangan bila GD server tidak ada)
            'address' => 'nullable|string|max:1000',
        ]);

        try {
            $result = $this->attendanceService->checkOut(auth()->user(), $request->all());
        } catch (\Throwable $e) {
            // Tulis penyebab asli ke log (Vercel > Logs), jangan tampilkan detail ke user
            Log::error('Attendance checkOut gagal: ' . $e->getMessage(), [
                'user_id' => auth()->id(),
                'exception' => get_class($e),
                'file' => $e->getFile() . ':' . $e->getLine(),
            ]);

            return back()
                ->withInput($request->except('photo_data', 'photo_stamped'))
                ->with('error', 'Absen gagal diproses. Coba lagi. Jika berulang, hubungi admin.' . (config('app.debug') ? ' [' . class_basename($e) . ': ' . \Illuminate\Support\Str::limit($e->getMessage(), 300) . ']' : ''));
        }

        if ($result['success']) {
            return redirect()
                ->route(my_route_name('attendance.index'))
                ->with('success', $result['message']);
        }

        return back()
            ->withInput()
            ->with('error', $result['message']);
    }

    public function forgotForm(Attendance $attendance)
    {
        abort_unless($attendance->user_id === auth()->id(), 403);

        if ($attendance->check_out || !$attendance->check_in || !$attendance->date->lt(Carbon::today())) {
            return redirect()->route(my_route_name('attendance.index'))->with('error', 'Absensi ini tidak perlu diisi selesai kerja manual.');
        }

        if ($attendance->date->lt(Carbon::today()->subDays(Attendance::FORGOT_CHECKOUT_DAYS))) {
            return redirect()->route(my_route_name('attendance.index'))->with('error', 'Lewat ' . Attendance::FORGOT_CHECKOUT_DAYS . ' hari, tidak bisa diisi sendiri. Hubungi admin.');
        }

        return view('karyawan.attendance.forgot', compact('attendance'));
    }

    public function forgot(Request $request, Attendance $attendance)
    {
        abort_unless($attendance->user_id === auth()->id(), 403);

        $data = $request->validate([
            'end_at' => 'required|date_format:Y-m-d\TH:i',
            'reason' => 'required|string|min:5|max:500',
        ]);

        try {
            $result = $this->attendanceService->forceCheckOut(auth()->user(), $attendance, $data);
        } catch (\Throwable $e) {
            Log::error('Attendance forceCheckOut gagal: ' . $e->getMessage(), ['user_id' => auth()->id(), 'file' => $e->getFile() . ':' . $e->getLine()]);

            return back()->withInput()->with('error', 'Proses gagal. Coba lagi. Jika berulang, hubungi admin.');
        }

        if (!$result['success']) {
            return back()->withInput()->with('error', $result['message']);
        }

        return redirect()->route(my_route_name('attendance.index'))->with('success', $result['message']);
    }

    public function history(Request $request)
    {
        $user = auth()->user();
        $month = $request->get('month', Carbon::now()->format('Y-m'));

        $attendances = $this->attendanceService->getUserAttendanceHistory($user, $month);

        $start = Carbon::createFromFormat('Y-m-d', $month . '-01');
        $rows = \App\Models\Leave::recap($attendances, $user->id, $start, $start->copy()->endOfMonth());

        return view('karyawan.attendance.history', compact('rows', 'month'));
    }
}
