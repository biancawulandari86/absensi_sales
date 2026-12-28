<?php
namespace App\Http\Controllers;

use App\Models\Quiz;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    public function manage()
    {
        return view('quizzes.manage', [
            'quizzes' => Quiz::with('users')->latest()->get(),
            'people' => User::with('role')->whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:20000',
            'target' => 'required|in:karyawan,atasan,pilih',
            'user_ids' => 'required_if:target,pilih|array',
        ]);
        $questions = $this->parse($data['body']);
        $ids = User::whereHas('role', fn ($q) => $q->whereIn('name', $data['target'] === 'pilih' ? ['karyawan', 'atasan'] : [$data['target']]))
            ->when($data['target'] === 'pilih', fn ($q) => $q->whereIn('id', $data['user_ids']))
            ->pluck('id');
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['target' => 'Tidak ada penerima kuis.']);
        }
        Quiz::create(['title' => $data['title'], 'questions' => $questions])->users()->attach($ids);

        return back()->with('success', 'Kuis dikirim ke ' . $ids->count() . ' orang.');
    }

    public function destroy(Quiz $quiz)
    {
        $quiz->delete();

        return back()->with('success', 'Kuis dihapus.');
    }

    public function index()
    {
        return view('quizzes.index', [
            'quizzes' => Quiz::with('users')->whereHas('users', fn ($q) => $q->where('users.id', auth()->id()))->latest()->get(),
        ]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $mine = $quiz->users()->where('users.id', auth()->id())->firstOrFail();
        abort_if($mine->pivot->score !== null, 403, 'Kuis sudah dikerjakan.');
        $answers = $request->validate([
            'answers' => 'required|array|size:' . count($quiz->questions),
            'answers.*' => 'required|string|max:255',
        ])['answers'];
        $norm = fn ($v) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', (string) $v)));
        $correct = collect($quiz->questions)->filter(function ($q, $i) use ($answers, $norm) {
            if (isset($q['accept'])) {
                return in_array($norm($answers[$i] ?? ''), array_map($norm, $q['accept']), true);
            }

            return (int) ($answers[$i] ?? -1) === $q['answer'];
        })->count();
        $score = (int) round($correct / count($quiz->questions) * 100);
        $quiz->users()->updateExistingPivot(auth()->id(), ['score' => $score]);

        return back()->with('success', 'Nilai kuis: ' . $score);
    }

    /** Blok dipisah baris kosong: baris 1 = soal, sisanya pilihan; jawaban benar diawali *. Isian: =jawaban. */
    private function parse(string $body): array
    {
        $out = [];
        foreach (preg_split('/\n\s*\n/', trim(str_replace("\r", '', $body))) as $n => $block) {
            $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), 'strlen'));
            $question = array_shift($lines);
            // Isian: satu baris diawali "=", jawaban alternatif dipisah |.
            if (count($lines) === 1 && str_starts_with($lines[0], '=')) {
                $accept = array_values(array_filter(array_map('trim', explode('|', substr($lines[0], 1))), 'strlen'));
                if ($accept) {
                    $out[] = ['q' => $question, 'accept' => $accept];
                    continue;
                }
            }
            $right = array_keys(array_filter($lines, fn ($l) => str_starts_with($l, '*')));
            if (count($lines) < 2 || count($right) !== 1) {
                throw ValidationException::withMessages(['body' => 'Soal ' . ($n + 1) . ': isi minimal 2 pilihan dengan tepat 1 bertanda *, atau 1 baris =jawaban.']);
            }
            $out[] = ['q' => $question, 'options' => array_map(fn ($l) => ltrim($l, '* '), $lines), 'answer' => $right[0]];
        }

        return $out;
    }
}
