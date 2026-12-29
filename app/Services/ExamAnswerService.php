<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\QuestionOption;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamAnswerService
{
    public function __construct(
        private readonly ExamTimingService $timingService,
        private readonly ExamScoringService $scoringService,
    ) {}

    /**
     * @return array{
     *     status: 'saved'|'expired'|'finished',
     *     applied?: bool,
     *     option?: string|null,
     *     is_doubt?: bool,
     *     client_seq?: int,
     *     remaining_seconds: int
     * }
     */
    public function saveAnswer(
        Attempt $attempt,
        int $questionId,
        ?string $option,
        bool $isDoubt,
        int $clientSeq,
        ?int $activeQuestionId = null,
        ?Carbon $now = null
    ): array {
        $now ??= now();

        if (! $this->timingService->isValidQuestionForAttempt($attempt, $questionId)) {
            throw ValidationException::withMessages([
                'question_id' => 'Soal tidak terdaftar pada pengerjaan ujian ini.',
            ]);
        }

        if ($activeQuestionId !== null && ! $this->timingService->isValidQuestionForAttempt($attempt, $activeQuestionId)) {
            $activeQuestionId = $questionId;
        }

        $normalizedOption = $option !== null && $option !== '' ? strtoupper($option) : null;
        if ($normalizedOption !== null && ! in_array($normalizedOption, QuestionOption::LABELS, true)) {
            throw ValidationException::withMessages([
                'option' => 'Pilihan jawaban harus A sampai E.',
            ]);
        }

        $txResult = DB::transaction(function () use (
            $attempt,
            $questionId,
            $normalizedOption,
            $isDoubt,
            $clientSeq,
            $activeQuestionId,
            $now
        ): array {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isFinished()) {
                return ['status' => 'finished', 'remaining_seconds' => 0];
            }

            if ($locked->isPastGraceDeadline($now)) {
                return ['status' => 'expired', 'remaining_seconds' => 0];
            }

            $this->timingService->applyElapsedToLockedAttempt(
                $locked,
                $activeQuestionId ?? $questionId,
                $now
            );

            /** @var AttemptAnswer $answer */
            $answer = AttemptAnswer::query()
                ->where('attempt_id', $locked->id)
                ->where('question_id', $questionId)
                ->lockForUpdate()
                ->firstOrFail();

            $applied = false;
            if ($clientSeq >= (int) $answer->client_seq) {
                $answer->forceFill([
                    'option' => $normalizedOption,
                    'is_doubt' => $isDoubt,
                    'client_seq' => $clientSeq,
                ])->save();
                $applied = true;
            }

            return [
                'status' => 'saved',
                'applied' => $applied,
                'option' => $answer->option,
                'is_doubt' => (bool) $answer->is_doubt,
                'client_seq' => (int) $answer->client_seq,
                'remaining_seconds' => $locked->remainingSeconds($now),
            ];
        });

        if ($txResult['status'] === 'expired') {
            $this->scoringService->finalize($attempt, $now);
        }

        return $txResult;
    }

    /**
     * @return array{status: 'ok'|'expired'|'finished', remaining_seconds: int}
     */
    public function recordActivity(Attempt $attempt, int $questionId, ?Carbon $now = null): array
    {
        $now ??= now();

        if (! $this->timingService->isValidQuestionForAttempt($attempt, $questionId)) {
            throw ValidationException::withMessages([
                'question_id' => 'Soal tidak terdaftar pada pengerjaan ujian ini.',
            ]);
        }

        $txResult = DB::transaction(function () use ($attempt, $questionId, $now): array {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isFinished()) {
                return ['status' => 'finished', 'remaining_seconds' => 0];
            }

            if ($locked->isPastGraceDeadline($now)) {
                return ['status' => 'expired', 'remaining_seconds' => 0];
            }

            $this->timingService->applyElapsedToLockedAttempt($locked, $questionId, $now);

            return [
                'status' => 'ok',
                'remaining_seconds' => $locked->remainingSeconds($now),
            ];
        });

        if ($txResult['status'] === 'expired') {
            $this->scoringService->finalize($attempt, $now);
        }

        return $txResult;
    }
}
