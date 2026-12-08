<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/** Saldo cuti per sales per jenis per tahun. Hari cuti = Senin-Jumat (sama dengan hitungan absen payroll). */
class LeaveBalanceService
{
    /** Hari kerja Senin-Jumat antara dua tanggal (inklusif). */
    public static function workingDays($start, $end): int
    {
        $day = Carbon::parse($start)->startOfDay();
        $last = Carbon::parse($end)->startOfDay();
        $n = 0;
        for (; $day->lte($last); $day->addDay()) {
            if ($day->isWeekday()) {
                $n++;
            }
        }

        return $n;
    }

    /** Kuota efektif: override per sales (leave_balances) atau default jenis. NULL = tanpa batas. */
    public static function quota(int $userId, LeaveType $type, int $year): ?int
    {
        $override = LeaveBalance::where('user_id', $userId)
            ->where('leave_type_id', $type->id)
            ->where('year', $year)
            ->value('quota_days');

        return $override !== null ? (int) $override : $type->quota_days;
    }

    /** Total hari cuti per status pada tahun tertentu (tahun = tahun tanggal mulai). */
    public static function days(int $userId, int $typeId, int $year, string $status, ?int $exceptLeaveId = null): int
    {
        return (int) Leave::where('user_id', $userId)
            ->where('type', 'annual')
            ->where('leave_type_id', $typeId)
            ->where('status', $status)
            ->whereYear('start_date', $year)
            ->when($exceptLeaveId, fn ($q) => $q->where('id', '!=', $exceptLeaveId))
            ->sum('days');
    }

    /** Ringkasan saldo satu sales: satu baris per jenis cuti aktif. */
    public static function summary(User $user, int $year): Collection
    {
        return LeaveType::active()->orderBy('id')->get()->map(function (LeaveType $type) use ($user, $year) {
            $quota = self::quota($user->id, $type, $year);
            $used = self::days($user->id, $type->id, $year, 'approved');
            $pending = self::days($user->id, $type->id, $year, 'pending');

            return (object) [
                'type' => $type,
                'quota' => $quota,
                'used' => $used,
                'pending' => $pending,
                'remaining' => $quota === null ? null : max(0, $quota - $used - $pending),
            ];
        });
    }

    /**
     * Cek pengajuan/persetujuan. Return pesan error atau null bila boleh.
     * $forApproval true: pending sendiri tidak dihitung dua kali; yang dihitung hanya approved.
     */
    public static function validate(User $user, LeaveType $type, $start, $end, int $days, ?int $exceptLeaveId = null, bool $forApproval = false): ?string
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);

        if ($start->year !== $end->year) {
            return 'Pengajuan tidak boleh lintas tahun. Pisahkan jadi dua pengajuan.';
        }
        if ($days < 1) {
            return 'Rentang tanggal tidak berisi hari kerja (Senin-Jumat).';
        }

        $overlap = Leave::where('user_id', $user->id)
            ->where('type', 'annual')
            ->whereIn('status', ['pending', 'approved'])
            ->when($exceptLeaveId, fn ($q) => $q->where('id', '!=', $exceptLeaveId))
            ->whereDate('start_date', '<=', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->exists();
        if ($overlap) {
            return 'Tanggal bertumpuk dengan pengajuan cuti lain yang masih menunggu atau sudah disetujui.';
        }

        $quota = self::quota($user->id, $type, $start->year);
        if ($quota !== null) {
            $taken = self::days($user->id, $type->id, $start->year, 'approved', $exceptLeaveId);
            if (! $forApproval) {
                $taken += self::days($user->id, $type->id, $start->year, 'pending', $exceptLeaveId);
            }
            $left = max(0, $quota - $taken);
            if ($days > $left) {
                return "Saldo {$type->name} {$start->year} tidak cukup: sisa {$left} hari, diajukan {$days} hari.";
            }
        }

        return null;
    }
}
