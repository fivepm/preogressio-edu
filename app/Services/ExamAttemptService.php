<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\AttemptSequence;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ExamAttemptService
{
    public function __construct(
        private readonly AttemptSnapshotService $snapshotService,
        private readonly ExamScoringService $scoringService,
    ) {}

    public function findActiveAttempt(User $user, TryoutPackage $package): ?Attempt
    {
        return Attempt::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->inProgress()
            ->latest('id')
            ->first();
    }

    /**
     * Memulai pengerjaan baru atau mengembalikan pengerjaan aktif jika sudah ada.
     * Aman terhadap klik ganda / dua tab bersamaan melalui Cache::lock + transaksi DB + unique active_lock_key.
     *
     * @throws AuthorizationException
     */
    public function startOrResume(User $user, TryoutPackage $package, ?Carbon $now = null): Attempt
    {
        $now ??= now();
        $lockKey = "exam:start:{$user->id}:{$package->id}";

        return Cache::lock($lockKey, 10)->block(5, function () use ($user, $package, $now): Attempt {
            $existingActive = $this->findActiveAttempt($user, $package);

            if ($existingActive !== null) {
                if (! $existingActive->isPastGraceDeadline($now)) {
                    return $existingActive;
                }

                // Pengerjaan lama sudah melewati deadline -> tutup otomatis dulu sebelum mulai yang baru.
                $this->scoringService->finalize($existingActive, $now);
            }

            if (! $package->isPublished()) {
                throw new AuthorizationException('Paket try out sedang tidak tersedia untuk dimulai.');
            }

            if (! $user->hasActiveEntitlement($package)) {
                throw new AuthorizationException('Kamu tidak memiliki akses aktif untuk memulai paket try out ini.');
            }

            $akbar = $package->isAkbarOnly() ? $package->tryoutAkbar()->first() : null;
            if ($akbar !== null) {
                if (! $akbar->isPublished()) {
                    throw new AuthorizationException('Try Out Akbar belum dibuka.');
                }
                if ($akbar->hasNotStarted($now)) {
                    throw new AuthorizationException('Jadwal Try Out Akbar belum dimulai.');
                }
                if ($akbar->hasEnded($now)) {
                    throw new AuthorizationException('Jadwal Try Out Akbar sudah berakhir.');
                }

                $alreadyFinished = Attempt::query()
                    ->where('user_id', $user->id)
                    ->where('package_id', $package->id)
                    ->finished()
                    ->exists();

                if ($alreadyFinished) {
                    throw new AuthorizationException('Try Out Akbar hanya dapat dikerjakan satu kali.');
                }
            }

            $snapshot = $this->snapshotService->buildForPackage($package);
            $durationMinutes = (int) ($snapshot['package']['duration_minutes'] ?? config('progressio.exam.duration_minutes', 100));
            $deadlineAt = $now->copy()->addMinutes($durationMinutes);
            if ($akbar !== null && $deadlineAt->gt($akbar->ends_at)) {
                $deadlineAt = $akbar->ends_at->copy();
            }
            $firstQuestionId = (int) ($snapshot['questions'][0]['question_id'] ?? 0) ?: null;

            try {
                return DB::transaction(function () use ($user, $package, $snapshot, $deadlineAt, $firstQuestionId, $now): Attempt {
                    $activeLocked = Attempt::query()
                        ->where('user_id', $user->id)
                        ->where('package_id', $package->id)
                        ->inProgress()
                        ->lockForUpdate()
                        ->first();

                    if ($activeLocked !== null && ! $activeLocked->isPastGraceDeadline($now)) {
                        return $activeLocked;
                    }

                    AttemptSequence::query()->insertOrIgnore([
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'last_number' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);

                    /** @var AttemptSequence $sequence */
                    $sequence = AttemptSequence::query()
                        ->where('user_id', $user->id)
                        ->where('package_id', $package->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                    $maxExistingNumber = (int) Attempt::query()
                        ->where('user_id', $user->id)
                        ->where('package_id', $package->id)
                        ->max('number');

                    $nextNumber = max((int) $sequence->last_number, $maxExistingNumber) + 1;
                    $sequence->update(['last_number' => $nextNumber]);

                    $attempt = Attempt::query()->create([
                        'user_id' => $user->id,
                        'package_id' => $package->id,
                        'number' => $nextNumber,
                        'status' => Attempt::STATUS_IN_PROGRESS,
                        'active_lock_key' => Attempt::activeLockKeyFor($user->id, $package->id),
                        'started_at' => $now,
                        'deadline_at' => $deadlineAt,
                        'active_question_id' => $firstQuestionId,
                        'last_activity_at' => $now,
                        'snapshot' => $snapshot,
                    ]);

                    $answerRows = [];
                    foreach ($snapshot['questions'] as $question) {
                        $answerRows[] = [
                            'attempt_id' => $attempt->id,
                            'question_id' => (int) $question['question_id'],
                            'position' => (int) $question['position'],
                            'option' => null,
                            'is_doubt' => false,
                            'seconds_spent' => 0,
                            'client_seq' => 0,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    AttemptAnswer::query()->insert($answerRows);
                    $this->snapshotService->syncMediaReferences($attempt, $snapshot);

                    return $attempt;
                });
            } catch (QueryException $e) {
                $fallback = $this->findActiveAttempt($user, $package);
                if ($fallback !== null && ! $fallback->isPastGraceDeadline($now)) {
                    return $fallback;
                }

                throw $e;
            }
        });
    }
}
