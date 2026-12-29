<?php

namespace Tests\Feature\Exam;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\SubMaterial;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamScoringAndSubmissionTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_scoring_calculates_twk_tiu_tkp_accurately_and_passes_only_when_all_three_thresholds_met(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage([
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 166,
        ]);
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        $twkCorrectCount = 0;
        $tiuCorrectCount = 0;
        $expectedTkpScore = 0;

        foreach ($attempt->snapshotQuestions() as $q) {
            $qId = $q['question_id'];
            $subtest = $q['subtest'];

            if ($subtest === SubMaterial::SUBTEST_TWK) {
                if ($twkCorrectCount < 13) {
                    // 13 * 5 = 65 (tepat memenuhi ambang 65)
                    $choice = $q['correct_option'];
                    $twkCorrectCount++;
                } elseif ($twkCorrectCount === 13) {
                    // 1 jawaban salah -> tetap 0
                    $choice = $q['correct_option'] === 'A' ? 'B' : 'A';
                    $twkCorrectCount++;
                } else {
                    // Sisanya kosong -> 0
                    $choice = null;
                }
            } elseif ($subtest === SubMaterial::SUBTEST_TIU) {
                if ($tiuCorrectCount < 16) {
                    // 16 * 5 = 80 (tepat memenuhi ambang 80)
                    $choice = $q['correct_option'];
                    $tiuCorrectCount++;
                } else {
                    $choice = null;
                }
            } else {
                // TKP: pilih opsi poin 5 untuk 34 soal (170 >= 166), sisanya kosong (0)
                if ($expectedTkpScore < 170) {
                    $best = collect($q['options'])->firstWhere('tkp_point', 5);
                    $choice = $best['label'];
                    $expectedTkpScore += 5;
                } else {
                    $choice = null;
                }
            }

            if ($choice !== null) {
                AttemptAnswer::query()
                    ->where('attempt_id', $attempt->id)
                    ->where('question_id', $qId)
                    ->update(['option' => $choice]);
            }
        }

        // Ubah ambang batas paket di DB setelah ujian dimulai -> penilaian tetap pakai snapshot (65/80/166).
        $package->update(['passing_twk' => 150, 'passing_tiu' => 175, 'passing_tkp' => 225]);

        $response = $this->actingAsParticipant($user)
            ->postJson(route('exam.finish', $attempt));

        $response->assertOk()
            ->assertJson([
                'finished' => true,
                'score_total' => 65 + 80 + 170,
                'passed' => true,
                'redirect_url' => route('exam.result', $attempt),
            ]);

        $attempt->refresh();
        $this->assertSame(Attempt::STATUS_FINISHED, $attempt->status);
        $this->assertNull($attempt->active_lock_key);
        $this->assertSame(65, $attempt->score_twk);
        $this->assertSame(80, $attempt->score_tiu);
        $this->assertSame(170, $attempt->score_tkp);
        $this->assertSame(315, $attempt->score_total);
        $this->assertTrue($attempt->passed);

        $this->actingAsParticipant($user)
            ->get(route('exam.result', $attempt))
            ->assertOk()
            ->assertSee('LULUS')
            ->assertSee('315')
            ->assertSee('Lihat Pembahasan dan KEY MASTER');
    }

    public function test_attempt_fails_when_one_subtest_is_below_threshold_even_with_high_total(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage([
            'passing_twk' => 65,
            'passing_tiu' => 80,
            'passing_tkp' => 166,
        ]);
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        $twkCount = 0;
        foreach ($attempt->snapshotQuestions() as $q) {
            $subtest = $q['subtest'];
            $choice = null;

            if ($subtest === SubMaterial::SUBTEST_TWK) {
                // Hanya 12 benar = 60 (< 65)
                if ($twkCount < 12) {
                    $choice = $q['correct_option'];
                    $twkCount++;
                }
            } elseif ($subtest === SubMaterial::SUBTEST_TIU) {
                // Semua 35 benar = 175
                $choice = $q['correct_option'];
            } else {
                // Semua 45 poin 5 = 225
                $best = collect($q['options'])->firstWhere('tkp_point', 5);
                $choice = $best['label'];
            }

            if ($choice !== null) {
                AttemptAnswer::query()
                    ->where('attempt_id', $attempt->id)
                    ->where('question_id', $q['question_id'])
                    ->update(['option' => $choice]);
            }
        }

        $finished = app(ExamScoringService::class)->finalize($attempt);

        $this->assertSame(60, $finished->score_twk);
        $this->assertSame(175, $finished->score_tiu);
        $this->assertSame(225, $finished->score_tkp);
        $this->assertSame(460, $finished->score_total);
        $this->assertFalse($finished->passed);

        $this->actingAsParticipant($user)
            ->get(route('exam.result', $finished))
            ->assertOk()
            ->assertSee('TIDAK LULUS')
            ->assertSee('460');
    }

    public function test_double_finish_submission_is_idempotent(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 0, 0));

        try {
            $user = $this->createVerifiedParticipant();
            $package = $this->createReadyPublishedPackage();
            $this->grantActiveEntitlement($user, $package);

            $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
            $q1 = $attempt->snapshotQuestions()[0];
            AttemptAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->where('question_id', $q1['question_id'])
                ->update(['option' => $q1['correct_option']]);

            Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 10, 0));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.finish', $attempt))
                ->assertOk()
                ->assertJson(['score_total' => 5]);

            $firstFinishedAt = $attempt->fresh()->finished_at?->toIso8601String();

            // Submit kedua 5 menit kemudian tidak mengubah skor atau waktu selesai.
            Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 15, 0));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.finish', $attempt))
                ->assertOk()
                ->assertJson(['score_total' => 5]);

            $this->assertSame($firstFinishedAt, $attempt->fresh()->finished_at?->toIso8601String());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_scheduled_command_finalizes_abandoned_expired_attempts_only(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 0, 0));

        try {
            $user1 = $this->createVerifiedParticipant();
            $user2 = $this->createVerifiedParticipant();
            $package = $this->createReadyPublishedPackage();
            $this->grantActiveEntitlement($user1, $package);
            $this->grantActiveEntitlement($user2, $package);

            $expiredAttempt = app(ExamAttemptService::class)->startOrResume($user1, $package);

            // User 2 mulai 60 menit lebih lambat -> belum expired saat user 1 sudah expired.
            Carbon::setTestNow(Carbon::create(2027, 1, 10, 11, 0, 0));
            $activeAttempt = app(ExamAttemptService::class)->startOrResume($user2, $package);

            // Maju ke 11:40:10 -> expiredAttempt (deadline 11:40:00 + 5s grace) sudah lewat, activeAttempt (deadline 12:40:00) masih aktif.
            Carbon::setTestNow(Carbon::create(2027, 1, 10, 11, 40, 10));

            $this->artisan('attempts:finalize-expired')->assertSuccessful();

            $expiredAttempt->refresh();
            $activeAttempt->refresh();

            $this->assertSame(Attempt::STATUS_FINISHED, $expiredAttempt->status);
            $this->assertSame(0, $expiredAttempt->score_total);
            $this->assertSame(Attempt::STATUS_IN_PROGRESS, $activeAttempt->status);

            // Jalankan ulang command -> tetap idempoten.
            $this->artisan('attempts:finalize-expired')->assertSuccessful();
            $this->assertSame(Attempt::STATUS_FINISHED, $expiredAttempt->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_other_user_cannot_finish_someone_elses_attempt(): void
    {
        $owner = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);

        $this->actingAsParticipant($intruder)
            ->postJson(route('exam.finish', $attempt))
            ->assertForbidden();

        $this->assertSame(Attempt::STATUS_IN_PROGRESS, $attempt->fresh()->status);
    }
}
