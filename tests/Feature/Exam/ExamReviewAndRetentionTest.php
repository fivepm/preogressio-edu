<?php

namespace Tests\Feature\Exam;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\QuestionMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamReviewAndRetentionTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_review_is_accessible_only_to_owner_after_attempt_finished_and_shows_key_master_and_tkp_points(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $owner = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();

        /** @var Question $firstQuestion */
        $firstQuestion = $package->questions()->firstOrFail();
        $expPath = app(QuestionMediaService::class)->store(
            UploadedFile::fake()->image('pembahasan.png', 40, 40),
            'explanations'
        );
        $firstQuestion->update(['explanation_image' => $expPath]);

        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);

        // Sebelum selesai: pembahasan & media pembahasan diblokir untuk pemilik maupun orang lain.
        $this->actingAsParticipant($owner)
            ->get(route('exam.review', $attempt))
            ->assertForbidden();

        $this->actingAsParticipant($intruder)
            ->get(route('exam.review', $attempt))
            ->assertForbidden();

        // Jawab 1 soal TKP dengan poin 4 (< 5 -> masuk filter "salah") dan 1 soal TKP dengan poin 5.
        $tkpQuestions = collect($attempt->snapshotQuestions())
            ->where('subtest', SubMaterial::SUBTEST_TKP)
            ->values();

        $tkp1 = $tkpQuestions[0];
        $optPoint4 = collect($tkp1['options'])->firstWhere('tkp_point', 4);
        AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $tkp1['question_id'])
            ->update(['option' => $optPoint4['label'], 'is_doubt' => true]);

        $tkp2 = $tkpQuestions[1];
        $optPoint5 = collect($tkp2['options'])->firstWhere('tkp_point', 5);
        AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $tkp2['question_id'])
            ->update(['option' => $optPoint5['label']]);

        app(ExamScoringService::class)->finalize($attempt);

        // Orang lain tetap tidak boleh melihat pembahasan setelah selesai.
        $this->actingAsParticipant($intruder)
            ->get(route('exam.review', $attempt))
            ->assertForbidden();

        // Pemilik bisa melihat pembahasan, KEY MASTER, poin TKP, dan gambar pembahasan.
        $response = $this->actingAsParticipant($owner)
            ->get(route('exam.review', $attempt));

        $response->assertOk();
        $response->assertSee('exam-review-state');
        $response->assertSee('TWK - No. 1-30');
        $response->assertSee('TIU - No. 31-65');
        $response->assertSee('TKP - No. 66-110');
        $response->assertSee('KEY MASTER');
        $response->assertSee('KEY MASTER rahasia soal 1.');
        $response->assertDontSee('KEY MASTER belum tersedia.');
        $response->assertSee('Pembahasan rahasia soal 1 (twk).');
        $response->assertSee('Poin 5');
        $response->assertSee('Poin 4');

        // Verifikasi hitungan filter TKP: 45 soal total, 1 soal poin 5 -> 44 soal poin < 5 ("salah"), 43 kosong, 1 ragu.
        $tabCounts = $response->viewData('tabCounts');
        $this->assertSame(45, $tabCounts['tkp']['all']);
        $this->assertSame(44, $tabCounts['tkp']['wrong']);
        $this->assertSame(1, $tabCounts['tkp']['doubt']);
        $this->assertSame(43, $tabCounts['tkp']['empty']);

        // Gambar pembahasan kini boleh diakses oleh pemilik.
        $this->actingAsParticipant($owner)
            ->get(route('exam.media.show', [$attempt, 1, 'explanation']))
            ->assertOk();

        // Orang lain tetap dilarang mengakses gambar pembahasan.
        $this->actingAsParticipant($intruder)
            ->get(route('exam.media.show', [$attempt, 1, 'explanation']))
            ->assertForbidden();
    }

    public function test_retention_keeps_first_finished_attempt_and_last_two_and_keeps_number_incrementing(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);

        $createdIds = [];

        // Kerjakan dan selesaikan 5 kali berturut-turut.
        for ($i = 1; $i <= 5; $i++) {
            $attempt = $attemptService->startOrResume($user, $package);
            $this->assertSame($i, $attempt->number);
            $createdIds[$i] = $attempt->id;
            $scoringService->finalize($attempt);
        }

        // Harus tersisa tepat 3 pengerjaan: #1 (pertama) serta #4 dan #5 (2 terakhir).
        $remainingNumbers = Attempt::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->orderBy('number')
            ->pluck('number')
            ->all();

        $this->assertSame([1, 4, 5], $remainingNumbers);

        // Attempt #2 dan #3 beserta jawabannya sudah terhapus.
        $this->assertDatabaseMissing('attempts', ['id' => $createdIds[2]]);
        $this->assertDatabaseMissing('attempts', ['id' => $createdIds[3]]);
        $this->assertDatabaseMissing('attempt_answers', ['attempt_id' => $createdIds[2]]);
        $this->assertDatabaseMissing('attempt_answers', ['attempt_id' => $createdIds[3]]);

        // Attempt #1 tidak pernah tertimpa.
        $this->assertDatabaseHas('attempts', ['id' => $createdIds[1], 'number' => 1]);

        // Mulai pengerjaan ke-6 -> nomor tetap naik menjadi 6, bukan bentrok dengan 2 atau 3!
        $sixth = $attemptService->startOrResume($user, $package);
        $this->assertSame(6, $sixth->number);

        $scoringService->finalize($sixth);

        $remainingAfterSixth = Attempt::query()
            ->where('user_id', $user->id)
            ->where('package_id', $package->id)
            ->orderBy('number')
            ->pluck('number')
            ->all();

        $this->assertSame([1, 5, 6], $remainingAfterSixth);
    }
}
