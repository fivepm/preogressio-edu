<?php

namespace Tests\Feature\Exam;

use App\Models\Attempt;
use App\Models\AttemptAnswer;
use App\Models\AttemptMediaReference;
use App\Models\AttemptSequence;
use App\Models\Operator;
use App\Models\Question;
use App\Models\TryoutPackage;
use App\Services\AttemptSnapshotService;
use App\Services\QuestionMediaService;
use App\Services\QuestionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamDatabaseAndSnapshotTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_exam_tables_and_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('tryout_packages', ['instructions', 'group_url']));

        $this->assertTrue(Schema::hasTable('attempts'));
        $this->assertTrue(Schema::hasColumns('attempts', [
            'user_id',
            'package_id',
            'number',
            'status',
            'active_lock_key',
            'started_at',
            'deadline_at',
            'finished_at',
            'active_question_id',
            'last_activity_at',
            'score_twk',
            'score_tiu',
            'score_tkp',
            'score_total',
            'passed',
            'snapshot',
        ]));

        $this->assertTrue(Schema::hasTable('attempt_answers'));
        $this->assertTrue(Schema::hasColumns('attempt_answers', [
            'attempt_id',
            'question_id',
            'position',
            'option',
            'is_doubt',
            'seconds_spent',
            'client_seq',
        ]));

        $this->assertTrue(Schema::hasTable('attempt_sequences'));
        $this->assertTrue(Schema::hasTable('attempt_media_references'));
    }

    public function test_active_lock_key_prevents_two_in_progress_attempts_for_same_user_and_package(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $snapshot = app(AttemptSnapshotService::class)->buildForPackage($package);

        $lockKey = Attempt::activeLockKeyFor($user->id, $package->id);

        Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 1,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => $lockKey,
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'snapshot' => $snapshot,
        ]);

        $this->expectException(QueryException::class);

        Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 2,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => $lockKey,
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'snapshot' => $snapshot,
        ]);
    }

    public function test_attempt_answers_enforces_unique_attempt_and_question(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $snapshot = app(AttemptSnapshotService::class)->buildForPackage($package);

        $attempt = Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 1,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => Attempt::activeLockKeyFor($user->id, $package->id),
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'snapshot' => $snapshot,
        ]);

        $firstQuestionId = $snapshot['questions'][0]['question_id'];

        AttemptAnswer::query()->create([
            'attempt_id' => $attempt->id,
            'question_id' => $firstQuestionId,
            'position' => 1,
            'option' => 'A',
        ]);

        $this->expectException(QueryException::class);

        AttemptAnswer::query()->create([
            'attempt_id' => $attempt->id,
            'question_id' => $firstQuestionId,
            'position' => 2,
            'option' => 'B',
        ]);
    }

    public function test_attempt_sequence_keeps_incrementing_even_after_attempts_deleted(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $snapshot = app(AttemptSnapshotService::class)->buildForPackage($package);

        $seq = AttemptSequence::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'last_number' => 2,
        ]);

        $attempt2 = Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 2,
            'status' => Attempt::STATUS_FINISHED,
            'active_lock_key' => null,
            'started_at' => now()->subHours(2),
            'deadline_at' => now()->subMinutes(20),
            'finished_at' => now()->subMinutes(30),
            'snapshot' => $snapshot,
        ]);

        $attempt2->delete();
        $seq->increment('last_number');
        $seq->refresh();

        $this->assertSame(3, $seq->last_number);
    }

    public function test_snapshot_contains_all_110_questions_and_public_projection_hides_secrets(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage([
            'passing_twk' => 70,
            'passing_tiu' => 85,
            'passing_tkp' => 170,
        ]);

        $snapshotService = app(AttemptSnapshotService::class);
        $snapshot = $snapshotService->buildForPackage($package);

        $this->assertCount(110, $snapshot['questions']);
        $this->assertSame(70, $snapshot['package']['passing_twk']);
        $this->assertSame(85, $snapshot['package']['passing_tiu']);
        $this->assertSame(170, $snapshot['package']['passing_tkp']);
        $this->assertSame(100, $snapshot['package']['duration_minutes']);

        $attempt = Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 1,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => Attempt::activeLockKeyFor($user->id, $package->id),
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'snapshot' => $snapshot,
        ]);

        $public = $snapshotService->publicExamQuestions(
            $attempt,
            static fn (int $pos, string $slot): string => "/ujian/{$attempt->id}/media/{$pos}/{$slot}"
        );

        $this->assertCount(110, $public);

        $encoded = json_encode($public);
        $this->assertIsString($encoded);
        $this->assertStringNotContainsString('correct_option', $encoded);
        $this->assertStringNotContainsString('is_correct', $encoded);
        $this->assertStringNotContainsString('tkp_point', $encoded);
        $this->assertStringNotContainsString('explanation', $encoded);
        $this->assertStringNotContainsString('key_master', $encoded);
        $this->assertStringNotContainsString('KEY MASTER rahasia', $encoded);
        $this->assertStringNotContainsString('Pembahasan rahasia', $encoded);
    }

    public function test_media_referenced_by_attempt_snapshot_is_not_deleted_when_question_updated(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $operator = Operator::query()->create([
            'name' => 'Operator Uji',
            'username' => 'op_media_'.uniqid(),
            'password' => 'Password123',
            'is_active' => true,
        ]);

        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();

        /** @var Question $firstQuestion */
        $firstQuestion = $package->questions()->with('options')->firstOrFail();

        $mediaService = app(QuestionMediaService::class);
        $originalBodyImage = $mediaService->store(UploadedFile::fake()->image('soal-lama.png', 100, 100), 'questions');
        $firstQuestion->update(['image' => $originalBodyImage]);

        $snapshotService = app(AttemptSnapshotService::class);
        $snapshot = $snapshotService->buildForPackage($package);

        $attempt = Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'number' => 1,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'active_lock_key' => Attempt::activeLockKeyFor($user->id, $package->id),
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(100),
            'snapshot' => $snapshot,
        ]);

        $snapshotService->syncMediaReferences($attempt, $snapshot);

        $this->assertTrue(AttemptMediaReference::query()->where('attempt_id', $attempt->id)->where('path', $originalBodyImage)->exists());
        Storage::disk(QuestionMediaService::DISK)->assertExists($originalBodyImage);

        // Kembalikan paket ke draft agar soal boleh diubah operator, lalu ganti gambarnya.
        $package->update(['status' => TryoutPackage::STATUS_DRAFT]);

        $questionService = app(QuestionService::class);
        $optionsPayload = [];
        foreach ($firstQuestion->options as $opt) {
            $optionsPayload[$opt->label] = [
                'body' => $opt->body,
                'tkp_point' => $opt->tkp_point,
            ];
        }

        $questionService->update(
            $firstQuestion,
            [
                'sub_material_id' => $firstQuestion->sub_material_id,
                'status' => Question::STATUS_READY,
                'body' => $firstQuestion->body,
                'explanation' => $firstQuestion->explanation,
                'key_master' => $firstQuestion->key_master,
                'correct_option' => 'A',
                'remove_image' => true,
                'options' => $optionsPayload,
            ],
            [],
            $operator
        );

        // File lama tetap aman karena masih direferensikan oleh snapshot attempt.
        Storage::disk(QuestionMediaService::DISK)->assertExists($originalBodyImage);

        // Setelah attempt dihapus dan soal sudah tidak memakai gambar itu, pembersihan yatim menghapus filenya.
        $attempt->delete();
        $mediaService->deleteIfUnreferenced($originalBodyImage);
        Storage::disk(QuestionMediaService::DISK)->assertMissing($originalBodyImage);
    }
}
