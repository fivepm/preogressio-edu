<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Services\AttemptSnapshotService;
use App\Services\ExamAnswerService;
use App\Services\ExamAttemptService;
use App\Services\ExamReviewService;
use App\Services\ExamScoringService;
use App\Services\ExamTimingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamAttemptService $attemptService,
        private readonly AttemptSnapshotService $snapshotService,
        private readonly ExamTimingService $timingService,
        private readonly ExamAnswerService $answerService,
        private readonly ExamScoringService $scoringService,
        private readonly ExamReviewService $reviewService,
    ) {}

    public function start(Request $request, TryoutPackage $package): RedirectResponse
    {
        $user = $request->user();

        if (! $package->isPublished()) {
            $active = $this->attemptService->findActiveAttempt($user, $package);
            if ($active === null) {
                abort(404);
            }
        }

        try {
            $attempt = $this->attemptService->startOrResume($user, $package);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return redirect()
                ->route('packages.show', $package)
                ->withErrors($e->errors());
        }

        return redirect()->route('exam.show', $attempt);
    }

    public function show(Request $request, Attempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($attempt->isFinished()) {
            return redirect()->route('exam.result', $attempt);
        }

        if ($attempt->isPastGraceDeadline()) {
            $this->scoringService->finalize($attempt);

            return redirect()->route('exam.result', $attempt);
        }

        $targetQuestionId = $attempt->active_question_id ?: $this->timingService->firstQuestionId($attempt);
        $attempt = $this->timingService->recordActivity($attempt, $targetQuestionId);

        $questions = $this->snapshotService->publicExamQuestions(
            $attempt,
            static fn (int $position, string $slot): string => route('exam.media.show', [$attempt, $position, $slot])
        );

        $answers = $attempt->answers()
            ->orderBy('position')
            ->get()
            ->mapWithKeys(static fn ($answer): array => [
                (int) $answer->question_id => [
                    'option' => $answer->option,
                    'is_doubt' => (bool) $answer->is_doubt,
                    'client_seq' => (int) $answer->client_seq,
                ],
            ])
            ->all();

        $maxSeq = (int) $attempt->answers()->max('client_seq');

        $initialIndex = 0;
        if ($attempt->active_question_id !== null) {
            foreach ($questions as $idx => $q) {
                if ((int) $q['question_id'] === (int) $attempt->active_question_id) {
                    $initialIndex = $idx;
                    break;
                }
            }
        }

        $pkgSnapshot = $attempt->snapshotPackage();

        return view('exam.show', [
            'attempt' => $attempt,
            'packageName' => (string) ($pkgSnapshot['name'] ?? $attempt->package?->name ?? 'Try Out SKD'),
            'questions' => $questions,
            'answers' => $answers,
            'initialIndex' => $initialIndex,
            'remainingSeconds' => $attempt->remainingSeconds(),
            'maxSeq' => $maxSeq,
        ]);
    }

    public function saveAnswer(Request $request, Attempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'min:1'],
            'option' => ['nullable', 'string', Rule::in(QuestionOption::LABELS)],
            'is_doubt' => ['required', 'boolean'],
            'client_seq' => ['required', 'integer', 'min:0'],
            'active_question_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $result = $this->answerService->saveAnswer(
            attempt: $attempt,
            questionId: (int) $validated['question_id'],
            option: $validated['option'] ?? null,
            isDoubt: (bool) $validated['is_doubt'],
            clientSeq: (int) $validated['client_seq'],
            activeQuestionId: isset($validated['active_question_id']) ? (int) $validated['active_question_id'] : null,
        );

        if ($result['status'] !== 'saved') {
            return response()->json([
                'expired' => $result['status'] === 'expired',
                'finished' => true,
                'message' => 'Waktu ujian sudah berakhir atau ujian telah diselesaikan.',
                'redirect_url' => route('exam.result', $attempt),
            ], 409);
        }

        return response()->json([
            'saved' => true,
            'applied' => $result['applied'] ?? true,
            'option' => $result['option'] ?? null,
            'is_doubt' => $result['is_doubt'] ?? false,
            'client_seq' => $result['client_seq'] ?? 0,
            'remaining_seconds' => $result['remaining_seconds'],
        ]);
    }

    public function recordActivity(Request $request, Attempt $attempt): JsonResponse
    {
        $this->authorizeOwner($request, $attempt);

        $validated = $request->validate([
            'question_id' => ['required', 'integer', 'min:1'],
        ]);

        $result = $this->answerService->recordActivity(
            attempt: $attempt,
            questionId: (int) $validated['question_id'],
        );

        if ($result['status'] !== 'ok') {
            return response()->json([
                'expired' => $result['status'] === 'expired',
                'finished' => true,
                'redirect_url' => route('exam.result', $attempt),
            ], 409);
        }

        return response()->json([
            'ok' => true,
            'remaining_seconds' => $result['remaining_seconds'],
        ]);
    }

    public function finish(Request $request, Attempt $attempt): JsonResponse|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        $finished = $this->scoringService->finalize($attempt);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'finished' => true,
                'score_total' => $finished->score_total,
                'passed' => $finished->passed,
                'redirect_url' => route('exam.result', $finished),
            ]);
        }

        return redirect()
            ->route('exam.result', $finished)
            ->with('status', 'Ujian berhasil diselesaikan dan dinilai.');
    }

    public function result(Request $request, Attempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if ($attempt->isInProgress()) {
            if ($attempt->isPastGraceDeadline()) {
                $attempt = $this->scoringService->finalize($attempt);
            } else {
                return redirect()->route('exam.show', $attempt);
            }
        }

        $attempt->load('package');
        $answersByQuestion = $attempt->answers()->get()->keyBy('question_id');
        $pkgSnapshot = $attempt->snapshotPackage();

        $breakdown = [
            SubMaterial::SUBTEST_TWK => [
                'label' => 'TWK',
                'name' => 'Tes Wawasan Kebangsaan',
                'score' => (int) $attempt->score_twk,
                'passing' => (int) ($pkgSnapshot['passing_twk'] ?? 65),
                'max' => 150,
                'total_questions' => 0,
                'answered' => 0,
                'correct' => 0,
                'wrong' => 0,
                'empty' => 0,
            ],
            SubMaterial::SUBTEST_TIU => [
                'label' => 'TIU',
                'name' => 'Tes Intelegensi Umum',
                'score' => (int) $attempt->score_tiu,
                'passing' => (int) ($pkgSnapshot['passing_tiu'] ?? 80),
                'max' => 175,
                'total_questions' => 0,
                'answered' => 0,
                'correct' => 0,
                'wrong' => 0,
                'empty' => 0,
            ],
            SubMaterial::SUBTEST_TKP => [
                'label' => 'TKP',
                'name' => 'Tes Karakteristik Pribadi',
                'score' => (int) $attempt->score_tkp,
                'passing' => (int) ($pkgSnapshot['passing_tkp'] ?? 166),
                'max' => 225,
                'total_questions' => 0,
                'answered' => 0,
                'correct' => 0,
                'wrong' => 0,
                'empty' => 0,
            ],
        ];

        foreach ($attempt->snapshotQuestions() as $q) {
            $subtest = (string) ($q['subtest'] ?? '');
            if (! isset($breakdown[$subtest])) {
                continue;
            }

            $breakdown[$subtest]['total_questions']++;
            $ans = $answersByQuestion->get((int) $q['question_id']);
            $selected = $ans?->option ? strtoupper((string) $ans->option) : null;

            if ($selected === null) {
                $breakdown[$subtest]['empty']++;

                continue;
            }

            $breakdown[$subtest]['answered']++;

            if ($subtest === SubMaterial::SUBTEST_TKP) {
                $point = 0;
                foreach ($q['options'] ?? [] as $opt) {
                    if (strtoupper((string) ($opt['label'] ?? '')) === $selected) {
                        $point = (int) ($opt['tkp_point'] ?? 0);
                        break;
                    }
                }
                if ($point === 5) {
                    $breakdown[$subtest]['correct']++;
                } else {
                    $breakdown[$subtest]['wrong']++;
                }
            } else {
                $correctOpt = isset($q['correct_option']) ? strtoupper((string) $q['correct_option']) : null;
                if ($correctOpt !== null && $selected === $correctOpt) {
                    $breakdown[$subtest]['correct']++;
                } else {
                    $breakdown[$subtest]['wrong']++;
                }
            }
        }

        $elapsedSeconds = 0;
        if ($attempt->started_at && $attempt->finished_at) {
            $elapsedSeconds = max(0, (int) $attempt->started_at->diffInSeconds($attempt->finished_at, false));
        }

        $attempt->load('package.tryoutAkbar');
        $akbar = $attempt->package?->tryoutAkbar;
        $resultsUnlocked = $akbar === null || $akbar->isResultsUnlocked();

        return view('exam.result', [
            'attempt' => $attempt,
            'pkgSnapshot' => $pkgSnapshot,
            'breakdown' => $breakdown,
            'elapsedSeconds' => $elapsedSeconds,
            'akbar' => $akbar,
            'resultsUnlocked' => $resultsUnlocked,
        ]);
    }

    public function review(Request $request, Attempt $attempt): View|RedirectResponse
    {
        $this->authorizeOwner($request, $attempt);

        if (! $attempt->isFinished()) {
            if ($attempt->isPastGraceDeadline()) {
                $attempt = $this->scoringService->finalize($attempt);
            } else {
                abort(403, 'Pembahasan hanya tersedia setelah ujian selesai.');
            }
        }

        $attempt->load('package.tryoutAkbar');
        $akbar = $attempt->package?->tryoutAkbar;
        if ($akbar !== null && ! $akbar->isResultsUnlocked()) {
            abort(403, 'Pembahasan dan KEY MASTER Try Out Akbar baru dapat dibuka setelah jadwal selesai.');
        }

        $payload = $this->reviewService->buildForAttempt($attempt, 'exam.media.show');

        return view('exam.review', [
            'attempt' => $attempt,
            'pkgSnapshot' => $payload['pkgSnapshot'],
            'reviewItems' => $payload['reviewItems'],
            'tabCounts' => $payload['tabCounts'],
            'savedHistory' => $payload['savedHistory'],
        ]);
    }

    private function authorizeOwner(Request $request, Attempt $attempt): void
    {
        $user = $request->user();
        if (! $user || (int) $attempt->user_id !== (int) $user->id) {
            abort(403, 'Anda tidak memiliki izin mengakses pengerjaan ujian ini.');
        }
    }
}
