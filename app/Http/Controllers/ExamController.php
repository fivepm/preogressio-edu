<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\QuestionOption;
use App\Models\TryoutPackage;
use App\Services\AttemptSnapshotService;
use App\Services\ExamAnswerService;
use App\Services\ExamAttemptService;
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

        return view('exam.result', [
            'attempt' => $attempt,
            'pkgSnapshot' => $attempt->snapshotPackage(),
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

        $attempt->load('package');

        return view('exam.review', [
            'attempt' => $attempt,
            'pkgSnapshot' => $attempt->snapshotPackage(),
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
