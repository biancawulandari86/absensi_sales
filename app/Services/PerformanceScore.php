<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\Visit;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Penilaian kinerja bulanan: jam kerja, jumlah kunjungan, dokter aktif, kuis (bobot sama). */
class PerformanceScore
{
    public const DEFAULTS = ['hours' => 160, 'visits' => 100, 'doctors' => 40];

    public function build(Collection $team, int $offset = 0): array
    {
        $offset = max(-24, min(0, $offset));
        $start = Carbon::today()->startOfMonth()->addMonthsNoOverflow($offset);
        $from = $start->toDateString();
        $to = $start->copy()->endOfMonth()->toDateString();
        $ids = $team->pluck('id')->all();

        $targets = [];
        foreach (self::DEFAULTS as $key => $default) {
            $targets[$key] = max(1, (int) Setting::get('perf_target_' . $key, $default));
        }

        $minutes = Attendance::workMinutesPerUser($ids, $from, $to);
        $visits = Visit::summaryPerUser(Visit::whereIn('user_id', $ids)->whereBetween('visit_date', [$from, $to]));

        // Nilai kuis masuk bulan batas akhirnya; belum dikerjakan = 0 setelah ditutup.
        $quizzes = DB::table('quiz_user')->join('quizzes', 'quizzes.id', '=', 'quiz_user.quiz_id')
            ->whereIn('quiz_user.user_id', $ids)
            ->whereBetween('quizzes.ends_on', [$from, $to])
            ->where(fn ($q) => $q->whereNotNull('quiz_user.score')->orWhere('quizzes.ends_on', '<', today()->toDateString()))
            ->selectRaw('quiz_user.user_id, avg(coalesce(quiz_user.score, 0)) as score')
            ->groupBy('quiz_user.user_id')->pluck('score', 'user_id');

        $rows = $team->map(function ($u) use ($minutes, $visits, $targets, $quizzes) {
            $actual = [
                'hours' => round(($minutes[$u->id] ?? 0) / 60, 1),
                'visits' => (int) ($visits->get($u->id)->total ?? 0),
                'doctors' => (int) ($visits->get($u->id)->customers ?? 0),
            ];
            $parts = [];
            foreach ($actual as $key => $value) {
                $parts[$key] = min(100, $value / $targets[$key] * 100);
            }
            $quiz = isset($quizzes[$u->id]) ? (int) round($quizzes[$u->id]) : null;
            if ($quiz !== null) {
                $parts['quiz'] = $quiz;
            }
            $score = (int) round(array_sum($parts) / count($parts));
            $grade = $score >= 85 ? 'Sangat Baik' : ($score >= 70 ? 'Baik' : ($score >= 50 ? 'Cukup' : 'Kurang'));

            return (object) ($actual + ['user' => $u, 'quiz' => $quiz, 'score' => $score, 'grade' => $grade]);
        })->sortByDesc('score')->values();

        return ['rows' => $rows, 'targets' => $targets, 'offset' => $offset, 'label' => $start->translatedFormat('F Y')];
    }
}
