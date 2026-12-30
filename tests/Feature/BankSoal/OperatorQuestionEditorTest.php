<?php

namespace Tests\Feature\BankSoal;

use App\Models\Entitlement;
use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperatorQuestionEditorTest extends TestCase
{
    use RefreshDatabase;

    private string $operatorPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
        $this->operatorPath = (string) config('progressio.operator.path', 'operator');
    }

    public function test_guest_and_peserta_cannot_access_operator_question_pages(): void
    {
        $user = User::factory()->create();

        $this->get("/{$this->operatorPath}/soal")
            ->assertRedirect(route('operator.login'));

        $this->actingAs($user, 'web')
            ->get("/{$this->operatorPath}/soal")
            ->assertRedirect(route('operator.login'));

        $this->actingAs($user, 'web')
            ->get("/{$this->operatorPath}/soal/tambah")
            ->assertRedirect(route('operator.login'));
    }

    public function test_operator_can_save_incomplete_draft_and_sanitizes_html(): void
    {
        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        $response = $this->actingAs($operator, 'operator')->post("/{$this->operatorPath}/soal", [
            'sub_material_id' => $subMaterial->id,
            'status' => Question::STATUS_DRAFT,
            'body' => '<p>Nilai <strong>Pancasila</strong> $\frac{1}{2}$ <script>alert(1)</script></p>',
            'explanation' => '<p onclick="evil()">Pembahasan awal</p><iframe src="https://evil.test"></iframe>',
            'key_master' => '',
            'options' => [
                'A' => ['body' => '<p>Opsi A</p>'],
            ],
        ]);

        $question = Question::query()->firstOrFail();
        $response->assertRedirect(route('operator.questions.edit', $question));

        $this->assertSame(Question::STATUS_DRAFT, $question->status);
        $this->assertStringContainsString('<strong>Pancasila</strong>', (string) $question->body);
        $this->assertStringContainsString('$\frac{1}{2}$', (string) $question->body);
        $this->assertStringNotContainsString('<script>', (string) $question->body);
        $this->assertStringNotContainsString('onclick', (string) $question->explanation);
        $this->assertStringNotContainsString('<iframe', (string) $question->explanation);
        $this->assertSame(5, $question->options()->count());
    }

    public function test_ready_twk_requires_complete_fields_and_exact_one_key(): void
    {
        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        // Gagal jika belum lengkap (KEY MASTER opsional sehingga tidak memicu error)
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => '<p>Soal TWK</p>',
                'options' => [
                    'A' => ['body' => 'Opsi A'],
                    'B' => ['body' => 'Opsi B'],
                    'C' => ['body' => 'Opsi C'],
                    'D' => ['body' => 'Opsi D'],
                    'E' => ['body' => 'Opsi E'],
                ],
            ])
            ->assertSessionHasErrors(['correct_option', 'explanation'])
            ->assertSessionDoesntHaveErrors(['key_master']);

        // Berhasil jika lengkap walau KEY MASTER dikosongkan
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => '<p>Soal TWK lengkap</p>',
                'correct_option' => 'C',
                'explanation' => '<p>Penjelasan rinci</p>',
                'key_master' => '',
                'options' => [
                    'A' => ['body' => 'Opsi A'],
                    'B' => ['body' => 'Opsi B'],
                    'C' => ['body' => 'Opsi C'],
                    'D' => ['body' => 'Opsi D'],
                    'E' => ['body' => 'Opsi E'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::query()->with('options')->firstOrFail();
        $this->assertSame(Question::STATUS_READY, $question->status);
        $this->assertNull($question->key_master);
        $this->assertSame(1, $question->options->where('is_correct', true)->count());
        $this->assertSame('C', $question->options->firstWhere('is_correct', true)?->label);
    }

    public function test_ready_tkp_requires_unique_points_1_to_5(): void
    {
        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TKP)->firstOrFail();

        // Poin duplikat ditolak
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => '<p>Soal TKP</p>',
                'explanation' => '<p>Pembahasan TKP</p>',
                'key_master' => '<p>Utamakan pelayanan</p>',
                'options' => [
                    'A' => ['body' => 'A', 'tkp_point' => 5],
                    'B' => ['body' => 'B', 'tkp_point' => 5],
                    'C' => ['body' => 'C', 'tkp_point' => 3],
                    'D' => ['body' => 'D', 'tkp_point' => 2],
                    'E' => ['body' => 'E', 'tkp_point' => 1],
                ],
            ])
            ->assertSessionHasErrors(['options']);

        // Poin 1..5 masing-masing sekali diterima
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => '<p>Soal TKP valid</p>',
                'explanation' => '<p>Pembahasan TKP</p>',
                'key_master' => '<p>Utamakan pelayanan</p>',
                'options' => [
                    'A' => ['body' => 'A', 'tkp_point' => 5],
                    'B' => ['body' => 'B', 'tkp_point' => 4],
                    'C' => ['body' => 'C', 'tkp_point' => 3],
                    'D' => ['body' => 'D', 'tkp_point' => 2],
                    'E' => ['body' => 'E', 'tkp_point' => 1],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::query()->with('options')->firstOrFail();
        $points = $question->options->pluck('tkp_point')->sort()->values()->all();
        $this->assertSame([1, 2, 3, 4, 5], $points);
        $this->assertSame(0, $question->options->where('is_correct', true)->count());
    }

    public function test_private_image_upload_validation_and_access_control(): void
    {
        Storage::fake('local');

        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->firstOrFail();

        // Tolak file non-gambar dan file > 2MB
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_DRAFT,
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
                'explanation_image' => UploadedFile::fake()->image('besar.png')->size(2500),
            ])
            ->assertSessionHasErrors(['image', 'explanation_image']);

        // Upload gambar valid tersimpan di disk privat dengan nama acak
        $this->actingAs($operator, 'operator')
            ->post("/{$this->operatorPath}/soal", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_READY,
                'body' => '<p>Soal Figural</p>',
                'image' => UploadedFile::fake()->image('asli-soal.png', 200, 200),
                'explanation' => '<p>Pembahasan figural</p>',
                'explanation_image' => UploadedFile::fake()->image('asli-pembahasan.jpg', 200, 200),
                'key_master' => '<p>Perhatikan rotasi 90 derajat</p>',
                'correct_option' => 'A',
                'options' => [
                    'A' => ['body' => 'A', 'image' => UploadedFile::fake()->image('opsi-a.webp', 100, 100)],
                    'B' => ['body' => 'B'],
                    'C' => ['body' => 'C'],
                    'D' => ['body' => 'D'],
                    'E' => ['body' => 'E'],
                ],
            ])
            ->assertSessionHasNoErrors();

        $question = Question::query()->with('options')->firstOrFail();
        $this->assertNotNull($question->image);
        $this->assertStringNotContainsString('asli-soal', $question->image);
        Storage::disk('local')->assertExists($question->image);
        Storage::disk('local')->assertExists((string) $question->explanation_image);
        Storage::disk('local')->assertExists((string) $question->options->firstWhere('label', 'A')?->image);

        // Operator aktif boleh akses
        $this->actingAs($operator, 'operator')
            ->get(route('question.media.show', [$question, 'body']))
            ->assertOk();

        // Tamu ditolak 403
        auth('operator')->logout();
        $this->get(route('question.media.show', [$question, 'body']))
            ->assertForbidden();

        // Peserta tanpa hak akses ditolak 403
        $pesertaTanpaAkses = User::factory()->create();
        $this->actingAs($pesertaTanpaAkses, 'web')
            ->get(route('question.media.show', [$question, 'body']))
            ->assertForbidden();

        // Peserta dengan entitlement aktif pada paket terbit yang memuat soal boleh akses 200
        $pesertaBerhak = User::factory()->create();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Figural',
            'slug' => 'paket-figural',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $package->questions()->attach($question->id, ['position' => 31]);

        Entitlement::query()->create([
            'user_id' => $pesertaBerhak->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(30),
        ]);

        $this->actingAs($pesertaBerhak, 'web')
            ->get(route('question.media.show', [$question, 'body']))
            ->assertOk();
    }

    public function test_question_in_package_cannot_be_deleted_and_published_package_locks_editing(): void
    {
        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        $question = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => '<p>Soal terpakai</p>',
            'explanation' => '<p>Pembahasan</p>',
            'key_master' => '<p>Key</p>',
            'status' => Question::STATUS_READY,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);
        foreach (QuestionOption::LABELS as $i => $label) {
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $label,
                'body' => "Opsi {$label}",
                'is_correct' => $i === 0,
            ]);
        }

        $package = TryoutPackage::query()->create([
            'name' => 'Paket Draft',
            'slug' => 'paket-draft',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);
        $package->questions()->attach($question->id, ['position' => 1]);

        // Masuk paket draft: tidak boleh dihapus
        $this->actingAs($operator, 'operator')
            ->delete("/{$this->operatorPath}/soal/{$question->id}")
            ->assertSessionHas('error');
        $this->assertDatabaseHas('questions', ['id' => $question->id]);

        // Masuk paket terbit: tidak boleh diubah atau diarsipkan
        $package->update(['status' => TryoutPackage::STATUS_PUBLISHED]);

        $this->actingAs($operator, 'operator')
            ->patch("/{$this->operatorPath}/soal/{$question->id}/arsipkan")
            ->assertSessionHas('error');
        $this->assertSame(Question::STATUS_READY, $question->fresh()->status);

        $this->actingAs($operator, 'operator')
            ->put("/{$this->operatorPath}/soal/{$question->id}", [
                'sub_material_id' => $subMaterial->id,
                'status' => Question::STATUS_DRAFT,
                'body' => '<p>Diubah paksa</p>',
            ])
            ->assertSessionHasErrors(['status']);

        // Setelah paket kembali ke draft, soal bisa diarsipkan
        $package->update(['status' => TryoutPackage::STATUS_DRAFT]);

        $this->actingAs($operator, 'operator')
            ->patch("/{$this->operatorPath}/soal/{$question->id}/arsipkan")
            ->assertRedirect(route('operator.questions.index'));
        $this->assertSame(Question::STATUS_ARCHIVED, $question->fresh()->status);
    }

    public function test_operator_can_filter_search_and_preview_questions(): void
    {
        $operator = Operator::factory()->create();
        $twk = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();
        $tiu = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->firstOrFail();

        $q1 = Question::query()->create([
            'sub_material_id' => $twk->id,
            'body' => '<p>UUD 1945 pasal 1</p>',
            'status' => Question::STATUS_READY,
            'created_by' => $operator->id,
        ]);
        $q2 = Question::query()->create([
            'sub_material_id' => $tiu->id,
            'body' => '<p>Deret angka 2, 4, 8</p>',
            'status' => Question::STATUS_DRAFT,
            'created_by' => $operator->id,
        ]);

        $this->actingAs($operator, 'operator')
            ->get("/{$this->operatorPath}/soal?q=UUD&subtest=twk&status=ready")
            ->assertOk()
            ->assertSee('UUD 1945 pasal 1')
            ->assertDontSee('Deret angka 2, 4, 8');

        $this->actingAs($operator, 'operator')
            ->get("/{$this->operatorPath}/soal/{$q1->id}/pratinjau")
            ->assertOk()
            ->assertSee('Tema Terang')
            ->assertSee('Tema Gelap')
            ->assertSee('UUD 1945 pasal 1');
    }
}
