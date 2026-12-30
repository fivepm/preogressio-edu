<?php

namespace Tests\Feature\BankSoal;

use App\Models\AttemptMediaReference;
use App\Models\Operator;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Services\ExamAttemptService;
use App\Services\ExamScoringService;
use App\Services\QuestionMediaService;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\Exam\Concerns\CreatesFullPackage;
use Tests\TestCase;

class OperatorInlineMediaTest extends TestCase
{
    use CreatesFullPackage;
    use RefreshDatabase;

    private string $operatorPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
        $this->operatorPath = (string) config('progressio.operator.path', 'operator');
    }

    public function test_operator_can_upload_inline_image_and_save_between_text_while_external_images_are_stripped(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->firstOrFail();

        $upload = $this->actingAs($operator, 'operator')
            ->postJson("/{$this->operatorPath}/soal/media-inline", [
                'image' => UploadedFile::fake()->image('pola-figural.png', 120, 80),
            ]);

        $upload->assertCreated()
            ->assertJsonStructure(['url', 'filename']);

        $inlineUrl = (string) $upload->json('url');
        $filename = (string) $upload->json('filename');
        $this->assertStringStartsWith('/media/soal/inline/', $inlineUrl);
        Storage::disk(QuestionMediaService::DISK)->assertExists('question-media/inline/'.$filename);

        // Operator dapat mengakses gambar inline tersebut
        $this->actingAs($operator, 'operator')
            ->get($inlineUrl)
            ->assertOk();

        // Tamu ditolak (logout operator terlebih dahulu)
        auth('operator')->logout();
        $this->get($inlineUrl)->assertForbidden();

        // Simpan soal dengan gambar di antara dua paragraf + coba sisipkan gambar eksternal berbahaya
        $bodyHtml = '<p>Perhatikan pola berikut:</p>'
            .'<p><img src="'.$inlineUrl.'" alt="Pola 1"></p>'
            .'<p>Tentukan gambar selanjutnya!</p>'
            .'<p><img src="https://evil.test/tracker.png" alt="Evil"></p>'
            .'<p><img src="data:image/png;base64,AAAA" alt="DataUri"></p>';

        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_DRAFT,
                'body' => $bodyHtml,
                'options' => [
                    'A' => ['body' => '<p>Opsi A <img src="'.$inlineUrl.'"></p>'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::query()->with('options')->firstOrFail();
        $this->assertStringContainsString('<img src="'.$inlineUrl.'"', (string) $question->body);
        $this->assertStringContainsString('Perhatikan pola berikut:', (string) $question->body);
        $this->assertStringContainsString('Tentukan gambar selanjutnya!', (string) $question->body);
        $this->assertStringNotContainsString('evil.test', (string) $question->body);
        $this->assertStringNotContainsString('data:image', (string) $question->body);

        $optionA = $question->options->firstWhere('label', 'A');
        $this->assertStringContainsString('<img src="'.$inlineUrl.'"', (string) $optionA?->body);
    }

    public function test_inline_image_access_control_during_exam_and_snapshot_protection(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $mediaService = app(QuestionMediaService::class);
        $bodyInlinePath = $mediaService->store(UploadedFile::fake()->image('soal-inline.png', 80, 80), QuestionMediaService::INLINE_FOLDER);
        $expInlinePath = $mediaService->store(UploadedFile::fake()->image('bahas-inline.png', 80, 80), QuestionMediaService::INLINE_FOLDER);

        $bodyInlineUrl = QuestionMediaService::inlineUrlForPath($bodyInlinePath);
        $expInlineUrl = QuestionMediaService::inlineUrlForPath($expInlinePath);

        $package = $this->createReadyPublishedPackage();
        /** @var Question $firstQuestion */
        $firstQuestion = $package->questions()->firstOrFail();
        $firstQuestion->update([
            'body' => '<p>Teks atas</p><p><img src="'.$bodyInlineUrl.'"></p><p>Teks bawah</p>',
            'explanation' => '<p>Langkah 1</p><p><img src="'.$expInlineUrl.'"></p><p>Langkah 2</p>',
        ]);

        $owner = $this->createVerifiedParticipant();
        $intruder = $this->createVerifiedParticipant();
        $this->grantActiveEntitlement($owner, $package);

        $attempt = app(ExamAttemptService::class)->startOrResume($owner, $package);

        // Snapshot otomatis mencatat kedua gambar inline ke attempt_media_references
        $this->assertTrue(AttemptMediaReference::query()->where('attempt_id', $attempt->id)->where('path', $bodyInlinePath)->exists());
        $this->assertTrue(AttemptMediaReference::query()->where('attempt_id', $attempt->id)->where('path', $expInlinePath)->exists());

        // Peserta tanpa akses ditolak
        $this->actingAsParticipant($intruder)->get($bodyInlineUrl)->assertForbidden();
        $this->actingAsParticipant($intruder)->get($expInlineUrl)->assertForbidden();

        // Saat ujian berlangsung: gambar inline di soal BOLEH, di pembahasan DIBLOKIR
        $this->actingAsParticipant($owner)->get($bodyInlineUrl)->assertOk();
        $this->actingAsParticipant($owner)->get($expInlineUrl)->assertForbidden();

        // Setelah ujian selesai: gambar inline di pembahasan kini BOLEH diakses pemilik
        app(ExamScoringService::class)->finalize($attempt);
        $this->actingAsParticipant($owner)->get($expInlineUrl)->assertOk();
        $this->actingAsParticipant($intruder)->get($expInlineUrl)->assertForbidden();
    }

    public function test_ready_question_accepts_image_only_options_and_empty_key_master(): void
    {
        Storage::fake(QuestionMediaService::DISK);

        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->firstOrFail();
        $mediaService = app(QuestionMediaService::class);
        $inlinePath = $mediaService->store(UploadedFile::fake()->image('opsi-figural.png', 120, 80), QuestionMediaService::INLINE_FOLDER);
        $inlineUrl = QuestionMediaService::inlineUrlForPath($inlinePath);
        $imageOnlyHtml = '<p><img src="'.$inlineUrl.'"></p>';

        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => $imageOnlyHtml,
                'correct_option' => 'B',
                'explanation' => $imageOnlyHtml,
                'key_master' => '',
                'options' => [
                    'A' => ['body' => $imageOnlyHtml],
                    'B' => ['body' => $imageOnlyHtml],
                    'C' => ['body' => $imageOnlyHtml],
                    'D' => ['body' => $imageOnlyHtml],
                    'E' => ['body' => $imageOnlyHtml],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::query()->with('options')->firstOrFail();
        $this->assertSame(Question::STATUS_READY, $question->status);
        $this->assertNull($question->key_master);
        $this->assertStringContainsString($inlineUrl, (string) $question->body);
        $this->assertStringContainsString($inlineUrl, (string) $question->options->firstWhere('label', 'B')?->body);
    }
}
