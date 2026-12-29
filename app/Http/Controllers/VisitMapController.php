<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Visit;
use Illuminate\Http\Request;

/** Peta penuh titik check-in kunjungan. Admin: semua sales; koordinator: bawahan. */
class VisitMapController extends Controller
{
    private const COLORS = ['#2563eb', '#dc2626', '#16a34a', '#d97706', '#7c3aed', '#db2777', '#0891b2', '#65a30d', '#4b5563', '#9a3412'];

    public function __invoke(Request $request)
    {
        $prefix = explode('.', (string) $request->route()->getName())[0];
        $request->validate(['user_id' => 'nullable|integer', 'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from']);
        $from = $request->input('from') ?: today()->toDateString();
        $to = $request->input('to') ?: $from;

        $employees = User::query()
            ->when($prefix === 'admin', fn ($q) => $q->whereHas('role', fn ($r) => $r->whereIn('name', ['karyawan', 'atasan'])))
            ->when($prefix !== 'admin', fn ($q) => $q->where('supervisor_id', auth()->id()))
            ->orderBy('name')->get(['id', 'name']);

        $ids = $employees->pluck('id');
        if ($request->filled('user_id')) {
            abort_unless($ids->contains((int) $request->user_id), 403);
            $ids = collect([(int) $request->user_id]);
        }
        // Warna tetap per sales walau difilter
        $colors = $employees->values()->mapWithKeys(fn ($u, $i) => [$u->id => self::COLORS[$i % count(self::COLORS)]]);

        $visits = Visit::with(['user:id,name', 'customer'])
            ->whereIn('user_id', $ids)
            ->whereBetween('visit_date', [$from, $to])
            ->whereNotNull('check_in_latitude')->whereNotNull('check_in_longitude')
            ->orderBy('check_in_at')->limit(2000)->get();

        $points = $visits->map(fn ($v) => [
            'lat' => $v->check_in_latitude,
            'lng' => $v->check_in_longitude,
            'user_id' => $v->user_id,
            'color' => $colors[$v->user_id] ?? self::COLORS[0],
            'label' => mb_strtoupper(mb_substr($v->user?->name ?? '?', 0, 2)),
            'title' => $v->customer?->name ?? 'Kunjungan',
            'time' => $v->check_in_at ? \Carbon\Carbon::parse($v->check_in_at)->translatedFormat('d M Y H:i') : '',
            'sub' => $v->user?->name,
        ])->values();

        $legend = $visits->groupBy('user_id')->map(fn ($list, $id) => [
            'name' => $list->first()->user?->name, 'color' => $colors[$id] ?? self::COLORS[0], 'total' => $list->count(),
        ])->values();

        return view('visits.map', compact('prefix', 'employees', 'points', 'legend', 'from', 'to'));
    }
}
