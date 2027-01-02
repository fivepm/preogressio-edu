<?php

namespace App\Services;

use App\Models\Attempt;
use App\Models\SubMaterial;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExamScoringService
{
    public function __construct(
        private readonly ExamTimingService $timingService,
        private readonly QuestionMediaService $mediaService,
    ) {}

    /**
     * Menyelesaikan dan menilai attempt secara idempoten (transaksi + lock),
     * lalu menjalankan retensi riwayat (simpan pengerjaan #1 + 2 selesai terakhir).
     */
    public function finalize(Attempt $attempt, ?Carbon $now = null): Attempt
    {
        $now ??= now();
        $candidateOrphanPaths = [];

        $finished = DB::transaction(function () use ($attempt, $now, &$candidateOrphanPaths): Attempt {
            /** @var Attempt $locked */
            $locked = Attempt::query()
                ->whereKey($attempt->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isFinished()) {
                return $locked;
            }

            $this->timingService->applyElapsedToLockedAttempt($locked, null, $now, closing: true);

            $answersByQuestionId = $locked->answers()
                ->lockForUpdate()
                ->get()
                ->keyBy('question_id');

            $scores = [
                SubMaterial::SUBTEST_TWK => 0,
                SubMaterial::SUBTEST_TIU => 0,
                SubMaterial::SUBTEST_TKP => 0,
            ];

            foreach ($locked->snapshotQuestions() as $question) {
                $questionId = (int) ($question['question_id'] ?? 0);
                $subtest = (string) ($question['subtest'] ?? '');
                $answer = $answersByQuestionId->get($questionId);
                $selected = $answer?->option ? strtoupper((string) $answer->option) : null;

                if ($selected === null) {
                    continue;
                }

                if ($subtest === SubMaterial::SUBTEST_TKP) {
                    foreach ($question['options'] ?? [] as $opt) {
                        if (strtoupper((string) ($opt['label'] ?? '')) === $selected) {
                            $point = (int) ($opt['tkp_point'] ?? 0);
                            $scores[SubMaterial::SUBTEST_TKP] += max(0, min(5, $point));
                            break;
                        }
                    }
                } elseif (isset($scores[$subtest])) {
                    $correct = isset($question['correct_option']) ? strtoupper((string) $question['correct_option']) : null;
                    if ($correct !== null && $selected === $correct) {
                        $scores[$subtest] += 5;
                    }
                }
            }

            $pkgSnapshot = $locked->snapshotPackage();
            $passingTwk = (int) ($pkgSnapshot['passing_twk'] ?? 65);
            $passingTiu = (int) ($pkgSnapshot['passing_tiu'] ?? 80);
            $passingTkp = (int) ($pkgSnapshot['passing_tkp'] ?? 166);

            $scoreTwk = $scores[SubMaterial::SUBTEST_TWK];
            $scoreTiu = $scores[SubMaterial::SUBTEST_TIU];
            $scoreTkp = $scores[SubMaterial::SUBTEST_TKP];
            $scoreTotal = $scoreTwk + $scoreTiu + $scoreTkp;
            $passed = ($scoreTwk >= $passingTwk)
                && ($scoreTiu >= $passingTiu)
                && ($scoreTkp >= $passingTkp);

            $finishedAt = $locked->deadline_at && $now->gt($locked->deadline_at)
                ? $locked->deadline_at->copy()
                : $now->copy();

            $locked->forceFill([
                'status' => Attempt::STATUS_FINISHED,
                'active_lock_key' => null,
                'finished_at' => $finishedAt,
                'score_twk' => $scoreTwk,
                'score_tiu' => $scoreTiu,
                'score_tkp' => $scoreTkp,
                'score_total' => $scoreTotal,
                'passed' => $passed,
            ])->save();

            $candidateOrphanPaths = $this->pruneHistoryWithinTransaction($locked->user_id, $locked->package_id);

            return $locked;
        });

        foreach ($candidateOrphanPaths as $path) {
            $this->mediaService->deleteIfUnreferenced($path);
        }

        if ($finished->number === 1) {
            ReportService::forgetPeerAverageCache((int) $finished->package_id);
            LeaderboardService::forgetPackageCache((int) $finished->package_id);
        }

        return $finished;
    }

    /**
     * Mempertahankan pengerjaan selesai pertama dan 2 pengerjaan selesai terakhir
     * per (user_id, package_id); menghapus sisanya.
     *
     * @return list<string>
     */
    private function pruneHistoryWithinTransaction(int $userId, int $packageId): array
    {
        $finishedAttempts = Attempt::query()
            ->where('user_id', $userId)
            ->where('package_id', $packageId)
            ->finished()
            ->orderBy('number')
            ->lockForUpdate()
            ->get();

        if ($finishedAttempts->count() <= 3) {
            return [];
        }

        $keepIds = collect([
            $finishedAttempts->first()->id,
            ...$finishedAttempts->slice(-2)->pluck('id')->all(),
        ])->unique()->all();

        $toDelete = $finishedAttempts->reject(
            static fn (Attempt $item): bool => in_array($item->id, $keepIds, true)
        );

        $paths = [];
        foreach ($toDelete as $oldAttempt) {
            $attemptPaths = $oldAttempt->mediaReferences()->pluck('path')->all();
            foreach ($attemptPaths as $path) {
                if (is_string($path) && $path !== '') {
                    $paths[] = $path;
                }
            }
            $oldAttempt->delete();
        }

        return array_values(array_unique($paths));
    }
}
