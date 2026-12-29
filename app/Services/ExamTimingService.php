<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\SubMaterial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExamTimingService
{
    /**
     * Mencatat waktu aktif di server secara atomik berdasarkan selisih waktu
     * sejak aktivitas terakhir. Jeda lebih dari 60 detik tidak dihitung.
     */
    public function recordActivity(Attempt $attempt, ?int $targetQuestionId = null, ?Carbon $now = null): Attempt
    {
        $now ??= now();

        return DB::transaction(function () use ($attempt, $targetQuestionId, $now): Attempt {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isInProgress()) {
                return $locked;
            }

            $this->applyElapsedToLockedAttempt($locked, $targetQuestionId, $now);

            return $locked;
        });
    }

    /**
     * Dipanggil di dalam transaksi yang sudah mengunci baris Attempt (`lockForUpdate`).
     */
    public function applyElapsedToLockedAttempt(Attempt $lockedAttempt, ?int $targetQuestionId, Carbon $now, bool $closing = false): void
    {
        $effectiveNow = $lockedAttempt->deadline_at && $now->gt($lockedAttempt->deadline_at)
            ? $lockedAttempt->deadline_at->copy()
            : $now->copy();

        $maxIdleGap = (int) config('progressio.exam.max_idle_gap_seconds', 60);

        if ($lockedAttempt->active_question_id !== null && $lockedAttempt->last_activity_at !== null) {
            $delta = (int) $lockedAttempt->last_activity_at->diffInSeconds($effectiveNow, false);

            if ($delta > 0 && $delta <= $maxIdleGap) {
                AttemptAnswer::query()
                    ->where('attempt_id', $lockedAttempt->id)
                    ->where('question_id', $lockedAttempt->active_question_id)
                    ->increment('seconds_spent', $delta);
            }
        }

        if ($closing) {
            $lockedAttempt->active_question_id = null;
        } elseif ($targetQuestionId !== null) {
            $lockedAttempt->active_question_id = $targetQuestionId;
        }

        $lockedAttempt->last_activity_at = $effectiveNow;
        $lockedAttempt->save();
    }

    /**
     * Memastikan question_id memang bagian dari snapshot attempt.
     */
    public function isValidQuestionForAttempt(Attempt $attempt, int $questionId): bool
    {
        foreach ($attempt->snapshotQuestions() as $question) {
            if ((int) ($question['question_id'] ?? 0) === $questionId) {
                return true;
            }
        }

        return false;
    }

    public function firstQuestionId(Attempt $attempt): ?int
    {
        $questions = $attempt->snapshotQuestions();
        if ($questions === []) {
            return null;
        }

        return (int) ($questions[0]['question_id'] ?? 0) ?: null;
    }

    public static function subtestLabel(string $subtest): string
    {
        return SubMaterial::labelForSubtest($subtest);
    }
}
