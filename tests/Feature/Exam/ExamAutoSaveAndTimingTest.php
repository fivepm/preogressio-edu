<?php

namespace Tests\Feature\Exam;

use App\Http\Middleware\EnsureSingleDevice;
use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Services\ExamAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamAutoSaveAndTimingTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_auto_save_persists_answer_and_doubt_and_ignores_stale_sequence(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        $q1Id = $attempt->snapshotQuestions()[0]['question_id'];

        // Kiriman lebih baru (seq 5) tiba lebih dulu.
        $this->actingAsParticipant($user)
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q1Id,
                'option' => 'C',
                'is_doubt' => true,
                'client_seq' => 5,
            ])
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'applied' => true,
                'option' => 'C',
                'is_doubt' => true,
                'client_seq' => 5,
            ])
            ->assertJsonStructure(['remaining_seconds']);

        // Kiriman lama (seq 2) datang belakangan -> TIDAK boleh menimpa seq 5.
        $this->actingAsParticipant($user)
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q1Id,
                'option' => 'A',
                'is_doubt' => false,
                'client_seq' => 2,
            ])
            ->assertOk()
            ->assertJson([
                'saved' => true,
                'applied' => false,
                'option' => 'C',
                'is_doubt' => true,
                'client_seq' => 5,
            ]);

        $answer = AttemptAnswer::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_id', $q1Id)
            ->firstOrFail();

        $this->assertSame('C', $answer->option);
        $this->assertTrue($answer->is_doubt);
        $this->assertSame(5, $answer->client_seq);
    }

    public function test_deadline_accepts_within_5_second_grace_and_rejects_after_grace(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 0, 0));

        try {
            $user = $this->createVerifiedParticipant();
            $package = $this->createReadyPublishedPackage();
            $this->grantActiveEntitlement($user, $package);

            $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
            $q1Id = $attempt->snapshotQuestions()[0]['question_id'];
            $q2Id = $attempt->snapshotQuestions()[1]['question_id'];

            // 4 detik setelah deadline (masih dalam toleransi 5 detik) -> diterima.
            Carbon::setTestNow($attempt->deadline_at->copy()->addSeconds(4));

            $this->actingAsParticipant($user)
                ->postJson(route('exam.answer', $attempt), [
                    'question_id' => $q1Id,
                    'option' => 'B',
                    'is_doubt' => false,
                    'client_seq' => 1,
                ])
                ->assertOk()
                ->assertJson([
                    'saved' => true,
                    'option' => 'B',
                    'remaining_seconds' => 0,
                ]);

            // 6 detik setelah deadline (lewat toleransi 5 detik) -> ditolak 409 dan attempt ditutup.
            Carbon::setTestNow($attempt->deadline_at->copy()->addSeconds(6));

            $this->actingAsParticipant($user)
                ->postJson(route('exam.answer', $attempt), [
                    'question_id' => $q2Id,
                    'option' => 'D',
                    'is_doubt' => false,
                    'client_seq' => 2,
                ])
                ->assertStatus(409)
                ->assertJson([
                    'expired' => true,
                    'finished' => true,
                    'redirect_url' => route('exam.result', $attempt),
                ]);

            $attempt->refresh();
            $this->assertSame(Attempt::STATUS_FINISHED, $attempt->status);

            $q2Answer = AttemptAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->where('question_id', $q2Id)
                ->firstOrFail();
            $this->assertNull($q2Answer->option);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_server_tracks_seconds_per_question_with_heartbeat_and_ignores_idle_gap_over_60_seconds(): void
    {
        Carbon::setTestNow(Carbon::create(2027, 1, 10, 10, 0, 0));

        try {
            $user = $this->createVerifiedParticipant();
            $package = $this->createReadyPublishedPackage();
            $this->grantActiveEntitlement($user, $package);

            $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
            $questions = $attempt->snapshotQuestions();
            $q1Id = $questions[0]['question_id'];
            $q2Id = $questions[1]['question_id'];
            $q3Id = $questions[2]['question_id'];
            $q50Id = $questions[49]['question_id'];

            // 15 detik di Q1 -> heartbeat
            Carbon::setTestNow(now()->addSeconds(15));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.activity', $attempt), ['question_id' => $q1Id])
                ->assertOk();

            // 10 detik lagi di Q1 lalu pindah ke Q2 -> total Q1 = 25 detik
            Carbon::setTestNow(now()->addSeconds(10));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.activity', $attempt), ['question_id' => $q2Id])
                ->assertOk();

            // 20 detik di Q2 lalu pindah ke Q3 -> total Q2 = 20 detik
            Carbon::setTestNow(now()->addSeconds(20));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.activity', $attempt), ['question_id' => $q3Id])
                ->assertOk();

            // Jeda 90 detik (> 60 detik tanpa heartbeat) di Q3 -> TIDAK dihitung
            Carbon::setTestNow(now()->addSeconds(90));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.activity', $attempt), ['question_id' => $q3Id])
                ->assertOk();

            // Aktif 12 detik di Q3 lalu jawab soal Q3 -> Q3 = 12 detik
            Carbon::setTestNow(now()->addSeconds(12));
            $this->actingAsParticipant($user)
                ->postJson(route('exam.answer', $attempt), [
                    'question_id' => $q3Id,
                    'option' => 'E',
                    'is_doubt' => false,
                    'client_seq' => 1,
                    'active_question_id' => $q3Id,
                ])
                ->assertOk();

            $byQ = $attempt->answers()->get()->keyBy('question_id');

            $this->assertSame(25, $byQ[$q1Id]->seconds_spent);
            $this->assertSame(20, $byQ[$q2Id]->seconds_spent);
            $this->assertSame(12, $byQ[$q3Id]->seconds_spent);
            $this->assertSame(0, $byQ[$q50Id]->seconds_spent);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_device_switch_continues_exam_and_blocks_old_session_from_saving(): void
    {
        $user = $this->createVerifiedParticipant([
            'active_session_token' => 'device-a-token',
        ]);
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);
        $q1Id = $attempt->snapshotQuestions()[0]['question_id'];
        $q2Id = $attempt->snapshotQuestions()[1]['question_id'];

        // Device A menyimpan jawaban Q1 = B.
        $this->actingAs($user)
            ->withSession(['device_token' => 'device-a-token'])
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q1Id,
                'option' => 'B',
                'is_doubt' => false,
                'client_seq' => 1,
            ])
            ->assertOk();

        // Device B login -> token aktif dirotasi.
        $user->update(['active_session_token' => 'device-b-token']);

        // Sesi lama (Device A) mencoba menyimpan -> ditolak 401 dan jawaban tidak berubah.
        $this->actingAs($user->fresh())
            ->withSession(['device_token' => 'device-a-token'])
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q1Id,
                'option' => 'E',
                'is_doubt' => true,
                'client_seq' => 2,
            ])
            ->assertUnauthorized()
            ->assertJson(['message' => EnsureSingleDevice::REJECTED_MESSAGE]);

        // Device B membuka halaman ujian dan melanjutkan dengan jawaban Q1 = B masih utuh.
        $this->actingAs($user->fresh())
            ->withSession(['device_token' => 'device-b-token'])
            ->get(route('exam.show', $attempt))
            ->assertOk();

        $this->actingAs($user->fresh())
            ->withSession(['device_token' => 'device-b-token'])
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q2Id,
                'option' => 'D',
                'is_doubt' => false,
                'client_seq' => 2,
            ])
            ->assertOk();

        $answers = $attempt->answers()->get()->keyBy('question_id');
        $this->assertSame('B', $answers[$q1Id]->option);
        $this->assertSame('D', $answers[$q2Id]->option);
    }

    public function test_other_user_cannot_save_answer_or_record_activity(): void
    {
        $owner = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);
        $q1Id = $attempt->snapshotQuestions()[0]['question_id'];

        $this->actingAsParticipant($intruder)
            ->postJson(route('exam.answer', $attempt), [
                'question_id' => $q1Id,
                'option' => 'A',
                'is_doubt' => false,
                'client_seq' => 1,
            ])
            ->assertForbidden();

        $this->actingAsParticipant($intruder)
            ->postJson(route('exam.activity', $attempt), [
                'question_id' => $q1Id,
            ])
            ->assertForbidden();
    }
}
