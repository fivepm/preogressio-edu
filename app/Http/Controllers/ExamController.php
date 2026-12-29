<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\TryoutPackage;
use App\Services\AttemptSnapshotService;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\ExamTimingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function __construct(
        private readonly ExamAttemptService $attemptService,
        private readonly AttemptSnapshotService $snapshotService,
        private readonly ExamTimingService $timingService,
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
