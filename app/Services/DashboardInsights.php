<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Leave;
use App\Models\User;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data dashboard kunjungan: ranking sales (minggu/bulan), kalender 1 bulan, total.
 * Dipakai dashboard admin (semua sales) dan koordinator (bawahan saja).
 */
class DashboardInsights
{
    /**
     * Status tiap sales hari ini (admin + atasan). Prioritas: kunjungan > izin/cuti > bekerja > selesai > belum check-in.
     * Return [rows, counts]; rows urut yang perlu perhatian dulu.
     */
    public function todayStatus(Collection $team): array
    {
        $today = Carbon::today();
        $ids = $team->pluck('id')->all();

        $attendances = Attendance::whereDate('date', $today)->whereIn('user_id', $ids)->get()->keyBy('user_id');
        $ongoing = Visit::with('customer')->where('status', 'ongoing')->whereIn('user_id', $ids)->get()->keyBy('user_id');
        $leaveToday = Leave::approvedMap($ids, $today, $today);

        $rows = $team->map(function ($u) use ($attendances, $ongoing, $leaveToday, $today) {
            $att = $attendances->get($u->id);
            $visit = $ongoing->get($u->id);
            $leave = $leaveToday[$u->id][$today->toDateString()] ?? null;

            if ($visit) {
                [$status, $detail] = ['visit', $visit->customer?->name];
            } elseif ($leave && ! $att) {
                [$status, $detail] = ['leave', $leave->typeLabel()];
            } elseif ($att && $att->check_out) {
                [$status, $detail] = ['done', null];
            } elseif ($att && $att->check_in) {
                [$status, $detail] = ['working', null];
            } else {
                [$status, $detail] = ['none', null];
            }

            return (object) [
                'user' => $u,
                'status' => $status,
                'detail' => $detail,
                'check_in' => $att?->check_in ? Carbon::parse($att->check_in)->format('H:i') : null,
            ];
        });

        $order = ['visit' => 0, 'working' => 1, 'none' => 2, 'leave' => 3, 'done' => 4];
        $rows = $rows->sortBy(fn ($r) => $order[$r->status])->values();

        $counts = [
            'total' => $team->count(),
            'present' => $attendances->filter(fn ($a) => $a->check_in)->count(),
            'visit' => $rows->where('status', 'visit')->count(),
            'leave' => $rows->where('status', 'leave')->count(),
            'none' => $rows->where('status', 'none')->count(),
        ];

        return [$rows, $counts];
    }

    /**
     * @param  Collection  $team  koleksi User (id, name, employee_id) = sales yang dihitung
     * @param  string  $period  week|month
     * @param  int  $offset  0 = periode ini, -1 = sebelumnya, dst (maks -24)
     */
    public function build(Collection $team, string $period = 'week', int $offset = 0): array
    {
        $period = in_array($period, ['week', 'month'], true) ? $period : 'week';
        $offset = max(-24, min(0, $offset));
        $ids = $team->pluck('id')->all();

        if ($period === 'week') {
            $start = Carbon::today()->startOfWeek(Carbon::MONDAY)->addWeeks($offset);
            $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
            $label = $start->translatedFormat('d M') . ' - ' . $end->translatedFormat('d M Y');
        } else {
            $start = Carbon::today()->startOfMonth()->addMonthsNoOverflow($offset);
            $end = $start->copy()->endOfMonth();
            $label = $start->translatedFormat('F Y');
        }

        // Ranking sales di periode terpilih
        $rows = Visit::whereIn('user_id', $ids)
            ->whereBetween('visit_date', [$start->toDateString(), $end->toDateString()])
            ->selectRaw(
                'user_id, count(*) as total, '
                . "count(*) filter (where status = 'done') as done, "
                . 'count(*) filter (where is_off_location) as off_location, '
                . 'count(*) filter (where close_type is not null) as forgot_checkout, '
                . 'count(distinct customer_id) as customers'
            )
            ->groupBy('user_id')
            ->get()
            ->keyBy('user_id');

        $ranking = $team->map(function ($u) use ($rows) {
            $r = $rows->get($u->id);

            return (object) [
                'user' => $u,
                'total' => (int) ($r->total ?? 0),
                'done' => (int) ($r->done ?? 0),
                'off_location' => (int) ($r->off_location ?? 0),
                'forgot_checkout' => (int) ($r->forgot_checkout ?? 0),
                'customers' => (int) ($r->customers ?? 0),
            ];
        })->sortByDesc('total')->values();

        $max = max(1, (int) $ranking->max('total'));
        $totals = [
            'visits' => (int) $ranking->sum('total'),
            'done' => (int) $ranking->sum('done'),
            'off_location' => (int) $ranking->sum('off_location'),
            'customers' => (int) $rows->sum('customers'),
            'active_sales' => $ranking->where('total', '>', 0)->count(),
            'team' => $team->count(),
        ];

        return [
            'period' => $period,
            'offset' => $offset,
            'label' => $label,
            'start' => $start,
            'end' => $end,
            'ranking' => $ranking,
            'max' => $max,
            'totals' => $totals,
            'calendar' => $this->calendar($ids, $start),
        ];
    }

    /** Kalender 1 bulan (bulan dari awal periode), heatmap jumlah kunjungan per hari. */
    protected function calendar(array $ids, Carbon $anchor): array
    {
        $monthStart = $anchor->copy()->startOfMonth();
        $monthEnd = $anchor->copy()->endOfMonth();

        $visitRows = Visit::whereIn('user_id', $ids)
            ->whereBetween('visit_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->selectRaw('visit_date, count(*) as total, count(distinct user_id) as sales')
            ->groupBy('visit_date')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->visit_date)->toDateString());

        $attRows = Attendance::whereIn('user_id', $ids)
            ->whereNotNull('check_in')
            ->whereBetween('date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->selectRaw('"date", count(*) as total')
            ->groupBy('date')
            ->get()
            ->keyBy(fn ($r) => Carbon::parse($r->date)->toDateString());

        $maxDay = max(1, (int) $visitRows->max('total'));

        $cells = [];
        $lead = $monthStart->dayOfWeekIso - 1; // Senin = 0
        for ($i = 0; $i < $lead; $i++) {
            $cells[] = null;
        }
        for ($d = $monthStart->copy(); $d->lte($monthEnd); $d->addDay()) {
            $key = $d->toDateString();
            $v = (int) ($visitRows[$key]->total ?? 0);
            $cells[] = [
                'date' => $key,
                'day' => $d->day,
                'visits' => $v,
                'sales' => (int) ($visitRows[$key]->sales ?? 0),
                'checkins' => (int) ($attRows[$key]->total ?? 0),
                'level' => $v === 0 ? 0 : min(4, (int) ceil($v / $maxDay * 4)),
                'today' => $d->isToday(),
                'future' => $d->isFuture(),
                'weekend' => $d->isWeekend(),
            ];
        }

        return [
            'title' => $monthStart->translatedFormat('F Y'),
            'cells' => $cells,
            'total' => (int) $visitRows->sum('total'),
        ];
    }

    /** Sales yang dihitung dashboard admin: semua role sales. */
    public static function allSales(): Collection
    {
        return User::whereHas('role', fn ($q) => $q->where('name', 'karyawan'))
            ->orderBy('name')->get(['id', 'name', 'employee_id']);
    }
}
