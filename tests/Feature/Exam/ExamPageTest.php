<?php

namespace Tests\Feature\Exam;

use App\Models\Question;
use App\Services\ExamAttemptService;
use App\Services\QuestionMediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class ExamPageTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    public function test_exam_page_renders_timer_questions_navigation_and_never_leaks_answers_or_key_master(): void
    {
        $user = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();
        $this->grantActiveEntitlement($user, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        $response = $this->actingAsParticipant($user)
            ->get(route('exam.show', $attempt));

        $response->assertOk();
        $response->assertSee($package->name);
        $response->assertSee('exam-initial-state');
        $response->assertSee('Daftar Soal');
        $response->assertSee('Akhiri Ujian');
        $response->assertSee('Ragu-ragu');
        $response->assertSee('Soal Selanjutnya');
        $response->assertSee('Sebelumnya');

        // Daftar nomor soal langsung 1..110 tanpa dipisah per materi subtes.
        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('subtestGroups', $content);
        $this->assertStringContainsString('x-for="(item, idx) in questions"', $content);

        // Kunci jawaban, poin TKP, pembahasan, dan KEY MASTER tidak boleh muncul di HTML/JSON ujian.
        $this->assertStringNotContainsString('correct_option', $content);
        $this->assertStringNotContainsString('is_correct', $content);
        $this->assertStringNotContainsString('tkp_point', $content);
        $this->assertStringNotContainsString('Pembahasan rahasia', $content);
        $this->assertStringNotContainsString('KEY MASTER rahasia', $content);
    }

    public function test_exam_media_serves_question_and_option_images_but_blocks_explanation_image_during_exam(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $user = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $package = $this->createReadyPublishedPackage();

        /** @var Question $firstQuestion */
        $firstQuestion = $package->questions()->with('options')->firstOrFail();
        $mediaService = app(QuestionMediaService::class);

        $bodyPath = $mediaService->store(UploadedFile::fake()->image('body.png', 40, 40), 'questions');
        $expPath = $mediaService->store(UploadedFile::fake()->image('exp.png', 40, 40), 'explanations');
        $optAPath = $mediaService->store(UploadedFile::fake()->image('opt-a.png', 40, 40), 'options');

        $firstQuestion->update([
            'image' => $bodyPath,
            'explanation_image' => $expPath,
        ]);
        $firstQuestion->options()->where('label', 'A')->update(['image' => $optAPath]);

        $this->grantActiveEntitlement($user, $package);
        $attempt = app(ExamAttemptService::class)->startOrResume($user, $package);

        // Pemilik bisa melihat gambar soal & gambar opsi saat ujian berlangsung.
        $this->actingAsParticipant($user)
            ->get(route('exam.media.show', [$attempt, 1, 'body']))
            ->assertOk();

        $this->actingAsParticipant($user)
            ->get(route('exam.media.show', [$attempt, 1, 'option-A']))
            ->assertOk();

        // Gambar pembahasan diblokir selama ujian belum selesai.
        $this->actingAsParticipant($user)
            ->get(route('exam.media.show', [$attempt, 1, 'explanation']))
            ->assertForbidden();

        // Peserta lain tidak bisa mengakses media attempt milik orang lain.
        $this->actingAsParticipant($intruder)
            ->get(route('exam.media.show', [$attempt, 1, 'body']))
            ->assertForbidden();
    }
}
