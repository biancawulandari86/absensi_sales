<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReportExport;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Maatwebsite\Excel\Facades\Excel;
use App\Support\PdfFooter;

class ReportController extends Controller
{
    private const PER_PAGE = 25;

    /** Prefix nama route (admin.reports / atasan.reports). Dipakai view untuk tab + download. */
    protected string $routeBase = 'admin.reports';

    /** Batas karyawan yang boleh dilihat. null = semua (admin). Atasan override: id bawahan. */
    protected function scopeIds(): ?array
    {
        return null;
    }

    /** Dropdown karyawan sesuai scope. */
    protected function employees()
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'karyawan'))
            ->when($this->scopeIds() !== null, fn ($q) => $q->whereIn('id', $this->scopeIds()))
            ->orderBy('name')->get(['id', 'name', 'employee_id']);
    }

    /** Gabung filter karyawan dengan scope. Return null (semua) atau array id; [0] = tidak ada hasil. */
    protected function userIds(?int $userId): ?array
    {
        $scope = $this->scopeIds();
        if ($scope === null) {
            return $userId ? [$userId] : null;
        }
        if ($userId) {
            return in_array($userId, $scope, true) ? [$userId] : [0];
        }

        return $scope ?: [0];
    }

    /** Halaman laporan: filter + tabel langsung tampil. type = attendance | leave. */
    public function index(Request $request)
    {
        $type = $request->input('type') === 'leave' ? 'leave' : 'attendance';
        [$startDate, $endDate] = $this->range($request);
        $userId = $request->filled('user_id') ? (int) $request->user_id : null;
        $status = in_array($request->status, ['pending', 'approved', 'rejected'], true) ? $request->status : null;

        $leaveMap = [];
        if ($type === 'attendance') {
            [$all, $leaveMap] = $this->attendanceRows($startDate, $endDate, $this->userIds($userId));
            $summary = [
                'Total baris' => $all->count(),
                'Hadir' => $all->filter(fn ($a) => $a->check_in)->count(),
                'Izin / cuti' => $all->filter(fn ($a) => isset($leaveMap[$a->user_id][$a->date->toDateString()]))->count(),
            ];
        } else {
            $all = $this->leaveRows($startDate, $endDate, $this->userIds($userId), $status);
            $summary = [
                'Total pengajuan' => $all->count(),
                'Approved' => $all->where('status', 'approved')->count(),
                'Pending' => $all->where('status', 'pending')->count(),
                'Rejected' => $all->where('status', 'rejected')->count(),
            ];
        }

        $page = max(1, (int) $request->input('page', 1));
        $rows = (new LengthAwarePaginator(
            $all->forPage($page, self::PER_PAGE)->values(),
            $all->count(),
            self::PER_PAGE,
            $page,
            ['path' => url()->current()]
        ))->withQueryString();

        $employees = $this->employees();
        $routeBase = $this->routeBase;

        // Query untuk tombol download + tab (ikut filter aktif)
        $query = array_filter([
            'type' => $type,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'user_id' => $userId,
            'status' => $type === 'leave' ? $status : null,
        ], fn ($v) => $v !== null && $v !== '');

        return view('admin.reports.index', compact('type', 'startDate', 'endDate', 'rows', 'leaveMap', 'summary', 'employees', 'query', 'routeBase'));
    }

    /** Download laporan absensi (GET dari tombol di halaman; POST tetap didukung). */
    public function attendance(Request $request)
    {
        [$startDate, $endDate, $userId, $format] = $this->exportInput($request);
        [$attendances, $leaveMap] = $this->attendanceRows($startDate, $endDate, $this->userIds($userId));
        $name = 'attendance-report-' . $startDate->format('Y-m-d') . '-to-' . $endDate->format('Y-m-d');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.attendance-pdf', compact('attendances', 'startDate', 'endDate', 'leaveMap'))->setPaper('a4', 'portrait');
            PdfFooter::apply($pdf, 'Laporan Absensi');

            return $pdf->download($name . '.pdf');
        }

        $rows = $attendances->map(fn ($a) => [
            $a->date->format('d/m/Y'),
            $a->user->name,
            $a->user->employee_id,
            $a->check_in ? Carbon::parse($a->check_in)->format('H:i') : '-',
            $a->check_out ? Carbon::parse($a->check_out)->format('H:i') : '-',
            $this->statusText($a, $leaveMap),
        ])->all();

        return Excel::download(new ReportExport(['Tanggal', 'Karyawan', 'NIK', 'Masuk', 'Pulang', 'Status'], $rows), $name . '.xlsx');
    }

    /** Download laporan izin/cuti. */
    public function leave(Request $request)
    {
        [$startDate, $endDate, $userId, $format] = $this->exportInput($request);
        $status = in_array($request->status, ['pending', 'approved', 'rejected'], true) ? $request->status : null;
        $leaves = $this->leaveRows($startDate, $endDate, $this->userIds($userId), $status);
        $name = 'leave-report-' . $startDate->format('Y-m-d') . '-to-' . $endDate->format('Y-m-d');

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('reports.leave-pdf', compact('leaves', 'startDate', 'endDate'))->setPaper('a4', 'landscape');
            PdfFooter::apply($pdf, 'Laporan Izin');

            return $pdf->download($name . '.pdf');
        }

        $rows = $leaves->map(fn ($l) => [
            $l->start_date->format('d/m/Y') . ' - ' . $l->end_date->format('d/m/Y'),
            $l->user->name,
            $l->user->employee_id,
            $l->typeLabel(),
            $l->days,
            $l->reason,
            ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'][$l->status] ?? ucfirst($l->status),
            $l->approver?->name ?? '-',
        ])->all();

        return Excel::download(new ReportExport(['Tanggal', 'Karyawan', 'NIK', 'Jenis', 'Hari', 'Alasan', 'Status', 'Approver'], $rows), $name . '.xlsx');
    }

    /** Rentang tanggal dari request; default awal bulan ini s/d hari ini. */
    private function range(Request $request): array
    {
        $parse = function ($v, $default) {
            try {
                return $v ? Carbon::parse($v)->startOfDay() : $default;
            } catch (\Throwable $e) {
                return $default;
            }
        };

        $start = $parse($request->input('start_date'), today()->startOfMonth());
        $end = $parse($request->input('end_date'), today());

        return $end->lt($start) ? [$end, $start] : [$start, $end];
    }

    private function exportInput(Request $request): array
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'format' => 'required|in:pdf,excel',
            'user_id' => 'nullable|integer',
        ]);

        return [
            Carbon::parse($request->start_date)->startOfDay(),
            Carbon::parse($request->end_date)->startOfDay(),
            $request->filled('user_id') ? (int) $request->user_id : null,
            $request->format,
        ];
    }

    /** Absensi + hari izin approved tanpa absensi, terbaru dulu. Return [rows, leaveMap]. */
    private function attendanceRows(Carbon $start, Carbon $end, ?array $userIds): array
    {
        $attendances = Attendance::with('user')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->orderBy('date', 'desc')
            ->get();

        $leaveMap = Leave::approvedMap($userIds, $start, $end);
        $present = $attendances->mapWithKeys(fn ($a) => [$a->user_id . '|' . $a->date->toDateString() => true]);
        foreach ($leaveMap as $uid => $days) {
            foreach ($days as $date => $leave) {
                if (! isset($present[$uid . '|' . $date])) {
                    $row = new Attendance(['user_id' => $uid, 'date' => $date]);
                    $attendances->push($row->setRelation('user', $leave->user));
                }
            }
        }

        return [$attendances->sortByDesc(fn ($a) => $a->date->toDateString())->values(), $leaveMap];
    }

    /** Pengajuan yang beririsan dengan rentang tanggal. */
    private function leaveRows(Carbon $start, Carbon $end, ?array $userIds, ?string $status)
    {
        return Leave::with('user', 'approver', 'leaveType')
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->when($userIds !== null, fn ($q) => $q->whereIn('user_id', $userIds))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->orderBy('start_date', 'desc')
            ->get();
    }

    private function statusText($attendance, array $leaveMap): string
    {
        $parts = [];
        if ($izin = $leaveMap[$attendance->user_id][$attendance->date->toDateString()] ?? null) {
            $parts[] = 'Izin: ' . $izin->typeLabel();
        }
        if ($attendance->check_in) {
            $parts[] = 'Hadir';
        } elseif (! $izin) {
            $parts[] = 'Belum absen';
        }

        return implode(', ', $parts);
    }
}
