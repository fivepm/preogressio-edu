<?php

namespace Tests\Feature\Report;

use App\Models\AttemptAnswer;
use App\Models\TryoutPackage;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamReportPageTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_owner_can_view_report_page_with_all_sections_and_deep_links(): void
    {
        $cpnsPackage = $this->createReadyPublishedPackage([
            'name' => 'Try Out CPNS Utama',
            'type' => TryoutPackage::TYPE_CPNS,
        ]);
        $kedinasanPackage = $this->createReadyPublishedPackage([
            'name' => 'Try Out Kedinasan 1',
            'type' => TryoutPackage::TYPE_KEDINASAN,
        ]);

        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $cpnsPackage);
        $this->grantActiveEntitlement($user, $kedinasanPackage);

        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);

        $attempt = $attemptService->startOrResume($user, $cpnsPackage);
        $questions = $attempt->snapshotQuestions();

        // Buat 1 soal sangat lambat agar muncul di 5 soal terlama & tautan pembahasan
        AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $questions[4]['question_id'])
            ->update([
                'option' => $questions[4]['correct_option'],
                'seconds_spent' => 145,
            ]);

        $now = now();
        $attempt->forceFill(['last_activity_at' => $now])->save();
        $finished = $scoringService->finalize($attempt, $now);

        // Selesaikan 1 paket Kedinasan agar kedua tren (CPNS & Kedinasan) terisi
        $kedAttempt = $attemptService->startOrResume($user, $kedinasanPackage);
        $scoringService->finalize($kedAttempt);

        $response = $this->actingAsParticipant($user)
            ->get(route('exam.report', $finished));

        $response->assertOk()
            ->assertSee('Report Pengerjaan #1')
            ->assertSee('Try Out CPNS Utama')
            ->assertSee('Rekomendasi Belajar')
            ->assertSee('Perolehan Per Subtes')
            ->assertSee('Analisis Per Sub Materi')
            ->assertSee('Statistik Waktu dan Soal Terlama')
            ->assertSee('5 Soal Terlama')
            ->assertSee('145 dtk')
            ->assertSee(route('exam.review', $finished).'?nomor=5', false)
            ->assertSee('Tren Skor CPNS')
            ->assertSee('Tren Skor Sekolah Kedinasan')
            ->assertSee('Try Out Kedinasan 1');
    }

    public function test_other_participant_cannot_view_someone_elses_report(): void
    {
        $package = $this->createReadyPublishedPackage();
        $owner = $this->createVerifiedParticipant();
        $other = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);
        $finished = app(ExamScoringService::class)->finalize($attempt);

        $this->actingAsParticipant($other)
            ->get(route('exam.report', $finished))
            ->assertForbidden();
    }

    public function test_report_remains_accessible_after_entitlement_expires(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();
        $entitlement = $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        $finished = app(ExamScoringService::class)->finalize($attempt);

        // Masa akses habis
        $entitlement->update(['ends_at' => now()->subMinute()]);

        $this->actingAsParticipant($user)
            ->get(route('exam.report', $finished))
            ->assertOk()
            ->assertSee('Report Pengerjaan #1');
    }

    public function test_repeating_exam_does_not_change_report_and_repeat_url_redirects_to_first_attempt(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $package);

        $attemptService = app(ExamAttemptService::class);
        $scoringService = app(ExamScoringService::class);

        // Pengerjaan #1: semua kosong -> skor 0
        $attempt1 = $attemptService->startOrResume($user, $package);
        $finished1 = $scoringService->finalize($attempt1);

        // Pengerjaan #2: jawab sebagian agar skor berbeda
        $attempt2 = $attemptService->startOrResume($user, $package);
        foreach (array_slice($attempt2->snapshotQuestions(), 0, 10) as $q) {
            AttemptAnswer::query()
                ->where('attempt_id', $attempt2->id)
                ->where('question_id', $q['question_id'])
                ->update(['option' => $q['correct_option']]);
        }
        $finished2 = $scoringService->finalize($attempt2);
        $this->assertGreaterThan(0, $finished2->score_total);

        // Akses report untuk attempt #2 dialihkan ke report attempt #1
        $this->actingAsParticipant($user)
            ->get(route('exam.report', $finished2))
            ->assertRedirect(route('exam.report', $finished1));

        // Report attempt #1 tetap bernilai skor 0 (tidak terpengaruh pengulangan)
        $this->actingAsParticipant($user)
            ->get(route('exam.report', $finished1))
            ->assertOk()
            ->assertSee('Report Pengerjaan #1');
        $this->assertSame(0, $finished1->fresh()->score_total);
    }

    public function test_package_detail_button_detail_perolehan_points_to_report_for_first_attempt(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        $finished = app(ExamScoringService::class)->finalize($attempt);

        $this->actingAsParticipant($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee(route('exam.report', $finished), false)
            ->assertSee('Detail Perolehan');
    }

    public function test_in_progress_attempt_redirects_to_exam_show(): void
    {
        $package = $this->createReadyPublishedPackage();
        $user = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        $this->actingAsParticipant($user)
            ->get(route('exam.report', $attempt))
            ->assertRedirect(route('exam.show', $attempt));
    }
}
