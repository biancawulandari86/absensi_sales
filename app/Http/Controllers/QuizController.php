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
            'people' => User::with('role')->whereHas('role', fn ($q) => $q->whereIn('name', ['karyawan', 'atasan']))->orderBy('name')->get(),
        ]);
    }

    public function history()
    {
        return view('quizzes.history', ['quizzes' => Quiz::with('users')->latest()->paginate(15)]);
    }

    public function show(Quiz $quiz)
    {
        return view('quizzes.show', ['quiz' => $quiz->load('users')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'starts_on' => 'required|date',
            'ends_on' => 'required|date|after_or_equal:starts_on',
            'items' => 'required|array|min:1|max:100',
            'items.*.q' => 'required|string|max:1000',
            'items.*.type' => 'required|in:pilihan,isian',
            'target' => 'required|in:karyawan,atasan,pilih',
            'user_ids' => 'required_if:target,pilih|array',
        ]);
        $questions = $this->build($request->input('items'));
        $ids = User::whereHas('role', fn ($q) => $q->whereIn('name', $data['target'] === 'pilih' ? ['karyawan', 'atasan'] : [$data['target']]))
            ->when($data['target'] === 'pilih', fn ($q) => $q->whereIn('id', $data['user_ids']))
            ->pluck('id');
        if ($ids->isEmpty()) {
            throw ValidationException::withMessages(['target' => 'Tidak ada penerima kuis.']);
        }
        Quiz::create(['title' => $data['title'], 'questions' => $questions, 'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on']])->users()->attach($ids);

        return redirect()->route('admin.quizzes.history')->with('success', 'Kuis dikirim ke ' . $ids->count() . ' orang.');
    }

    public function destroy(Quiz $quiz)
    {
        $quiz->delete();

        return redirect()->route('admin.quizzes.history')->with('success', 'Kuis dihapus.');
    }

    public function index(Request $request)
    {
        $history = $request->query('tab') === 'riwayat';
        $quizzes = Quiz::with('users')->whereHas('users', fn ($q) => $q->where('users.id', auth()->id()))->latest()->get()
            ->filter(function ($quiz) use ($history) {
                $done = $quiz->users->firstWhere('id', auth()->id())->pivot->score !== null;

                if ($quiz->status() === 'Belum dibuka') {
                    return false;
                }

                return $history === ($done || $quiz->status() === 'Ditutup');
            });

        return view('quizzes.index', compact('quizzes', 'history'));
    }

    public function take(Quiz $quiz)
    {
        $mine = $quiz->users()->where('users.id', auth()->id())->firstOrFail();

        abort_if($quiz->status() === 'Belum dibuka', 404);

        return view('quizzes.take', ['quiz' => $quiz, 'score' => $mine->pivot->score]);
    }

    public function submit(Request $request, Quiz $quiz)
    {
        $mine = $quiz->users()->where('users.id', auth()->id())->firstOrFail();
        abort_if($mine->pivot->score !== null, 403, 'Kuis sudah dikerjakan.');
        abort_if($quiz->status() !== 'Dibuka', 403, 'Kuis tidak sedang dibuka.');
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
        $quiz->users()->updateExistingPivot(auth()->id(), ['score' => $score, 'answers' => json_encode(array_values($answers))]);

        return back()->with('success', 'Nilai kuis: ' . $score);
    }

    private function build(array $items): array
    {
        $out = [];
        foreach (array_values($items) as $n => $item) {
            if ($item['type'] === 'isian') {
                $accept = array_values(array_filter(array_map('trim', explode('|', $item['accept'] ?? '')), 'strlen'));
                if ($accept) {
                    $out[] = ['q' => $item['q'], 'accept' => $accept];
                    continue;
                }
            } else {
                $options = array_map(fn ($o) => trim((string) $o), array_values($item['options'] ?? []));
                $right = (int) ($item['answer'] ?? -1);
                $filled = array_filter($options, 'strlen');
                if (count($filled) >= 2 && isset($filled[$right])) {
                    $answer = array_search($right, array_keys($filled), true);
                    $out[] = ['q' => $item['q'], 'options' => array_values($filled), 'answer' => $answer];
                    continue;
                }
            }
            throw ValidationException::withMessages(['items' => 'Soal ' . ($n + 1) . ': lengkapi pilihan dan kunci jawaban.']);
        }

        return $out;
    }
}
