<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware(['auth', 'verified'])->group(function () {
    // Profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Data wilayah (dropdown alamat bertingkat)
    Route::get('/wilayah', [App\Http\Controllers\WilayahController::class, 'children'])->name('wilayah.children');

    // Dashboard redirect based on role
    Route::get('/dashboard', function () {
        $user = auth()->user();
        
        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        } elseif ($user->isAtasan()) {
            return redirect()->route('atasan.dashboard');
        } else {
            return redirect()->route('karyawan.dashboard');
        }
    })->name('dashboard');
});

// Admin routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    
    // User management
    Route::resource('users', App\Http\Controllers\Admin\UserController::class);
    
    // Sales: customers + visits (lokasi kantor dihapus)
    Route::resource('customers', App\Http\Controllers\Admin\CustomerController::class);
    Route::resource('customers.addresses', App\Http\Controllers\CustomerAddressController::class)->except(['index', 'show'])->scoped();
    Route::get('/visits', [App\Http\Controllers\Admin\VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/route-report', App\Http\Controllers\VisitRouteReportController::class)->name('visits.route-report');
    Route::get('/visits/sales-report', App\Http\Controllers\VisitSalesReportController::class)->name('visits.sales-report');
    Route::get('/visits/map', App\Http\Controllers\VisitMapController::class)->name('visits.map');
    Route::get('/visits/{visit}', [App\Http\Controllers\Admin\VisitController::class, 'show'])->name('visits.show');

    // Attendance management
    Route::get('/attendances', [App\Http\Controllers\Admin\AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('/attendances/{attendance}', [App\Http\Controllers\Admin\AttendanceController::class, 'show'])->name('attendances.show');
    
    // Izin / tidak masuk
    Route::get('/izin', [App\Http\Controllers\Admin\LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/izin/{leave}', [App\Http\Controllers\Admin\LeaveController::class, 'show'])->name('leaves.show');
    Route::post('/izin/{leave}/approve', [App\Http\Controllers\Admin\LeaveController::class, 'approve'])->name('leaves.approve');
    Route::post('/izin/{leave}/reject', [App\Http\Controllers\Admin\LeaveController::class, 'reject'])->name('leaves.reject');
    
    // Cuti (saldo + pengajuan) + jenis cuti
    Route::get('/cuti', [App\Http\Controllers\Admin\CutiController::class, 'index'])->name('cuti.index');
    Route::get('/cuti/saldo', [App\Http\Controllers\Admin\CutiController::class, 'balances'])->name('cuti.balances');
    Route::put('/cuti/saldo/{user}', [App\Http\Controllers\Admin\CutiController::class, 'updateBalance'])->name('cuti.balances.update');
    Route::get('/cuti/{leave}', [App\Http\Controllers\Admin\CutiController::class, 'show'])->name('cuti.show');
    Route::post('/cuti/{leave}/approve', [App\Http\Controllers\Admin\CutiController::class, 'approve'])->name('cuti.approve');
    Route::post('/cuti/{leave}/reject', [App\Http\Controllers\Admin\CutiController::class, 'reject'])->name('cuti.reject');
    Route::get('/settings/jenis-cuti', [App\Http\Controllers\Admin\LeaveTypeController::class, 'index'])->name('leave-types.index');
    Route::post('/settings/jenis-cuti', [App\Http\Controllers\Admin\LeaveTypeController::class, 'store'])->name('leave-types.store');
    Route::put('/settings/jenis-cuti/{leaveType}', [App\Http\Controllers\Admin\LeaveTypeController::class, 'update'])->name('leave-types.update');
    Route::delete('/settings/jenis-cuti/{leaveType}', [App\Http\Controllers\Admin\LeaveTypeController::class, 'destroy'])->name('leave-types.destroy');

    // Payroll
    Route::get('/salaries', [App\Http\Controllers\Admin\SalarySettingController::class, 'index'])->name('salaries.index');
    Route::put('/salaries/period', [App\Http\Controllers\Admin\SalarySettingController::class, 'updatePeriod'])->name('salaries.period');
    Route::put('/salaries/{user}/operational', [App\Http\Controllers\Admin\SalarySettingController::class, 'updateOperational'])->name('salaries.operational');
    Route::put('/salaries/{user}', [App\Http\Controllers\Admin\SalarySettingController::class, 'update'])->name('salaries.update');
    Route::put('/payrolls/{payroll}', [App\Http\Controllers\Admin\PayrollController::class, 'update'])->name('payrolls.update');
    Route::get('/payrolls', [App\Http\Controllers\Admin\PayrollController::class, 'index'])->name('payrolls.index');
    Route::post('/payrolls/generate', [App\Http\Controllers\Admin\PayrollController::class, 'generate'])->name('payrolls.generate');
    Route::get('/payrolls/{payroll}', [App\Http\Controllers\Admin\PayrollController::class, 'show'])->name('payrolls.show');
    Route::get('/payrolls/{payroll}/download', [App\Http\Controllers\Admin\PayrollController::class, 'download'])->name('payrolls.download');
    
    // Reports
    Route::get('/reports', [App\Http\Controllers\Admin\ReportController::class, 'index'])->name('reports.index');
    Route::match(['get', 'post'], '/reports/attendance', [App\Http\Controllers\Admin\ReportController::class, 'attendance'])->name('reports.attendance');
    Route::match(['get', 'post'], '/reports/leave', [App\Http\Controllers\Admin\ReportController::class, 'leave'])->name('reports.leave');
    
    // Settings
    Route::get('/settings', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [App\Http\Controllers\Admin\SettingController::class, 'update'])->name('settings.update');
    
    // Klaim BBM (review + audit) + master kendaraan
    Route::get('/bbm', [App\Http\Controllers\Admin\FuelClaimController::class, 'index'])->name('bbm.index');
    Route::get('/bbm/audit', [App\Http\Controllers\Admin\FuelClaimController::class, 'audit'])->name('bbm.audit');
    Route::get('/bbm/audit/export', [App\Http\Controllers\Admin\FuelClaimController::class, 'auditExport'])->name('bbm.audit.export');
    Route::get('/bbm/recap', [App\Http\Controllers\Admin\FuelClaimController::class, 'recap'])->name('bbm.recap');
    Route::get('/bbm/recap/export', [App\Http\Controllers\Admin\FuelClaimController::class, 'recapExport'])->name('bbm.recap.export');
    Route::post('/bbm/tolerance', [App\Http\Controllers\Admin\FuelClaimController::class, 'tolerance'])->name('bbm.tolerance');
    Route::get('/bbm/{claim}', [App\Http\Controllers\Admin\FuelClaimController::class, 'show'])->name('bbm.show');
    Route::post('/bbm/{claim}/approve', [App\Http\Controllers\Admin\FuelClaimController::class, 'approve'])->name('bbm.approve');
    Route::post('/bbm/{claim}/reject', [App\Http\Controllers\Admin\FuelClaimController::class, 'reject'])->name('bbm.reject');
    // Master kendaraan: submenu Pengaturan (URL /admin/settings/kendaraan, nama rute tetap admin.vehicles.*)
    Route::resource('settings/kendaraan', App\Http\Controllers\Admin\VehicleController::class)->names('vehicles')->parameters(['kendaraan' => 'vehicle'])->only(['index', 'store', 'update', 'destroy']);

    // Audit logs
    Route::resource('announcements', App\Http\Controllers\Admin\AnnouncementController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('/audit-logs', [App\Http\Controllers\Admin\AuditLogController::class, 'index'])->name('audit-logs.index');
});

// Atasan routes
Route::middleware(['auth', 'role:atasan'])->prefix('atasan')->name('atasan.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Atasan\DashboardController::class, 'index'])->name('dashboard');
    
    // Team attendance
    Route::get('/team-attendance', [App\Http\Controllers\Atasan\TeamAttendanceController::class, 'index'])->name('team-attendance.index');
    Route::get('/team-attendance/{user}', [App\Http\Controllers\Atasan\TeamAttendanceController::class, 'show'])->name('team-attendance.show');
    
    // Kunjungan tim
    Route::get('/visits', [App\Http\Controllers\Atasan\VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/route-report', App\Http\Controllers\VisitRouteReportController::class)->name('visits.route-report');
    Route::get('/visits/sales-report', App\Http\Controllers\VisitSalesReportController::class)->name('visits.sales-report');
    Route::get('/visits/map', App\Http\Controllers\VisitMapController::class)->name('visits.map');
    Route::get('/visits/{visit}', [App\Http\Controllers\Atasan\VisitController::class, 'show'])->name('visits.show');

    // Customer milik bawahan (read-only)
    Route::get('/customers', [App\Http\Controllers\Atasan\CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/{customer}', [App\Http\Controllers\Atasan\CustomerController::class, 'show'])->name('customers.show');

    // Approvals
    Route::get('/approvals', [App\Http\Controllers\Atasan\ApprovalController::class, 'index'])->name('approvals.index');
    
    // Persetujuan izin
    Route::get('/izin', [App\Http\Controllers\Atasan\LeaveController::class, 'index'])->name('leaves.index');
    Route::get('/izin/{leave}', [App\Http\Controllers\Atasan\LeaveController::class, 'show'])->name('leaves.show');
    Route::post('/izin/{leave}/approve', [App\Http\Controllers\Atasan\LeaveController::class, 'approve'])->name('leaves.approve');
    Route::post('/izin/{leave}/reject', [App\Http\Controllers\Atasan\LeaveController::class, 'reject'])->name('leaves.reject');
    
    // Cuti tim (saldo bawahan + persetujuan)
    Route::get('/cuti', [App\Http\Controllers\Atasan\CutiController::class, 'index'])->name('cuti.index');
    Route::get('/cuti/{leave}', [App\Http\Controllers\Atasan\CutiController::class, 'show'])->name('cuti.show');
    Route::post('/cuti/{leave}/approve', [App\Http\Controllers\Atasan\CutiController::class, 'approve'])->name('cuti.approve');
    Route::post('/cuti/{leave}/reject', [App\Http\Controllers\Atasan\CutiController::class, 'reject'])->name('cuti.reject');

    // Reports
    Route::get('/reports', [App\Http\Controllers\Atasan\ReportController::class, 'index'])->name('reports.index');
    Route::match(['get', 'post'], '/reports/attendance', [App\Http\Controllers\Atasan\ReportController::class, 'attendance'])->name('reports.attendance');
    Route::match(['get', 'post'], '/reports/leave', [App\Http\Controllers\Atasan\ReportController::class, 'leave'])->name('reports.leave');

    // Absensi + kunjungan + klaim BBM atasan sendiri (atasan.saya.*). Controller sama dengan sales (lihat helper my_route_name).
    // Kunjungan atasan hanya ke customer milik sales bawahannya (Customer::scopeVisitableBy).
    Route::prefix('saya')->name('saya.')->group(function () {
        Route::get('/attendance', [App\Http\Controllers\Karyawan\AttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/check-in', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkInForm'])->name('attendance.check-in');
        Route::post('/attendance/check-in', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkIn'])->name('attendance.check-in.submit');
        Route::get('/attendance/check-out', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkOutForm'])->name('attendance.check-out');
        Route::post('/attendance/check-out', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkOut'])->name('attendance.check-out.submit');
        Route::get('/attendance/{attendance}/forgot', [App\Http\Controllers\Karyawan\AttendanceController::class, 'forgotForm'])->name('attendance.forgot');
        Route::post('/attendance/{attendance}/forgot', [App\Http\Controllers\Karyawan\AttendanceController::class, 'forgot'])->name('attendance.forgot.submit');
        Route::get('/attendance/history', [App\Http\Controllers\Karyawan\AttendanceController::class, 'history'])->name('attendance.history');

        Route::get('/visits', [App\Http\Controllers\Karyawan\VisitController::class, 'index'])->name('visits.index');
        Route::get('/visits/create', [App\Http\Controllers\Karyawan\VisitController::class, 'create'])->name('visits.create');
        Route::post('/visits', [App\Http\Controllers\Karyawan\VisitController::class, 'store'])->name('visits.store');
        Route::get('/visits/route-report', App\Http\Controllers\VisitRouteReportController::class)->name('visits.route-report');
        Route::get('/visits/sales-report', App\Http\Controllers\VisitSalesReportController::class)->name('visits.sales-report');
        Route::get('/visits/{visit}', [App\Http\Controllers\Karyawan\VisitController::class, 'show'])->name('visits.show');
        Route::get('/visits/{visit}/check-out', [App\Http\Controllers\Karyawan\VisitController::class, 'checkOutForm'])->name('visits.check-out');
        Route::post('/visits/{visit}/check-out', [App\Http\Controllers\Karyawan\VisitController::class, 'checkOut'])->name('visits.check-out.submit');
        Route::get('/visits/{visit}/close', [App\Http\Controllers\Karyawan\VisitController::class, 'closeForm'])->name('visits.close');
        Route::post('/visits/{visit}/close', [App\Http\Controllers\Karyawan\VisitController::class, 'close'])->name('visits.close.submit');

        Route::get('/bbm', [App\Http\Controllers\Karyawan\FuelClaimController::class, 'index'])->name('bbm.index');
        Route::get('/bbm/create', [App\Http\Controllers\Karyawan\FuelClaimController::class, 'create'])->name('bbm.create');
        Route::post('/bbm', [App\Http\Controllers\Karyawan\FuelClaimController::class, 'store'])->name('bbm.store');
        Route::get('/bbm/{claim}', [App\Http\Controllers\Karyawan\FuelClaimController::class, 'show'])->name('bbm.show');
        Route::delete('/bbm/{claim}', [App\Http\Controllers\Karyawan\FuelClaimController::class, 'destroy'])->name('bbm.destroy');
    });
});

// Karyawan routes
Route::middleware(['auth', 'role:karyawan'])->prefix('karyawan')->name('karyawan.')->group(function () {
    Route::get('/dashboard', [App\Http\Controllers\Karyawan\DashboardController::class, 'index'])->name('dashboard');
    
    // Attendance
    Route::get('/attendance', [App\Http\Controllers\Karyawan\AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/check-in', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkInForm'])->name('attendance.check-in');
    Route::post('/attendance/check-in', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkIn'])->name('attendance.check-in.submit');
    Route::get('/attendance/check-out', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkOutForm'])->name('attendance.check-out');
    Route::post('/attendance/check-out', [App\Http\Controllers\Karyawan\AttendanceController::class, 'checkOut'])->name('attendance.check-out.submit');
    Route::get('/attendance/{attendance}/forgot', [App\Http\Controllers\Karyawan\AttendanceController::class, 'forgotForm'])->name('attendance.forgot');
    Route::post('/attendance/{attendance}/forgot', [App\Http\Controllers\Karyawan\AttendanceController::class, 'forgot'])->name('attendance.forgot.submit');
    Route::get('/attendance/history', [App\Http\Controllers\Karyawan\AttendanceController::class, 'history'])->name('attendance.history');
    
    // Customers + kunjungan (sales)
    Route::resource('customers', App\Http\Controllers\Karyawan\CustomerController::class);
    Route::resource('customers.addresses', App\Http\Controllers\CustomerAddressController::class)->except(['index', 'show'])->scoped();
    Route::get('/visits', [App\Http\Controllers\Karyawan\VisitController::class, 'index'])->name('visits.index');
    Route::get('/visits/create', [App\Http\Controllers\Karyawan\VisitController::class, 'create'])->name('visits.create');
    Route::post('/visits', [App\Http\Controllers\Karyawan\VisitController::class, 'store'])->name('visits.store');
    Route::get('/visits/route-report', App\Http\Controllers\VisitRouteReportController::class)->name('visits.route-report');
    Route::get('/visits/sales-report', App\Http\Controllers\VisitSalesReportController::class)->name('visits.sales-report');
    Route::get('/visits/{visit}', [App\Http\Controllers\Karyawan\VisitController::class, 'show'])->name('visits.show');
    Route::get('/visits/{visit}/check-out', [App\Http\Controllers\Karyawan\VisitController::class, 'checkOutForm'])->name('visits.check-out');
    Route::post('/visits/{visit}/check-out', [App\Http\Controllers\Karyawan\VisitController::class, 'checkOut'])->name('visits.check-out.submit');
    Route::get('/visits/{visit}/close', [App\Http\Controllers\Karyawan\VisitController::class, 'closeForm'])->name('visits.close');
    Route::post('/visits/{visit}/close', [App\Http\Controllers\Karyawan\VisitController::class, 'close'])->name('visits.close.submit');

    // Izin / tidak masuk (tabel `leaves`, URL /izin)
    Route::resource('izin', App\Http\Controllers\Karyawan\LeaveController::class)->names('leaves')->parameters(['izin' => 'leave']);
    
    // Cuti: saldo + riwayat + ajukan
    Route::get('/cuti', [App\Http\Controllers\Karyawan\CutiController::class, 'index'])->name('cuti.index');
    Route::get('/cuti/create', [App\Http\Controllers\Karyawan\CutiController::class, 'create'])->name('cuti.create');
    Route::post('/cuti', [App\Http\Controllers\Karyawan\CutiController::class, 'store'])->name('cuti.store');
    Route::get('/cuti/{leave}', [App\Http\Controllers\Karyawan\CutiController::class, 'show'])->name('cuti.show');
    Route::delete('/cuti/{leave}', [App\Http\Controllers\Karyawan\CutiController::class, 'destroy'])->name('cuti.destroy');


    // Payroll
    Route::get('/payrolls', [App\Http\Controllers\Karyawan\PayrollController::class, 'index'])->name('payrolls.index');
    Route::get('/payrolls/{payroll}', [App\Http\Controllers\Karyawan\PayrollController::class, 'show'])->name('payrolls.show');
    Route::get('/payrolls/{payroll}/download', [App\Http\Controllers\Karyawan\PayrollController::class, 'download'])->name('payrolls.download');
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('kuis', [App\Http\Controllers\QuizController::class, 'manage'])->name('quizzes.index');
    Route::post('kuis', [App\Http\Controllers\QuizController::class, 'store'])->name('quizzes.store');
    Route::delete('kuis/{quiz}', [App\Http\Controllers\QuizController::class, 'destroy'])->name('quizzes.destroy');
    Route::get('kuis/riwayat', [App\Http\Controllers\QuizController::class, 'history'])->name('quizzes.history');
    Route::get('kuis/{quiz}', [App\Http\Controllers\QuizController::class, 'show'])->name('quizzes.show');
});

Route::middleware(['auth', 'role:karyawan,atasan'])->group(function () {
    Route::get('kuis', [App\Http\Controllers\QuizController::class, 'index'])->name('quizzes.index');
    Route::post('kuis/{quiz}', [App\Http\Controllers\QuizController::class, 'submit'])->name('quizzes.submit');
    Route::get('kuis/{quiz}', [App\Http\Controllers\QuizController::class, 'take'])->name('quizzes.take');
});

require __DIR__.'/auth.php';
