<?php

namespace Tests\Feature\BankSoal;

use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperatorUiAndStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
    }

    public function test_operator_sidebar_subtest_pages_and_cross_material_create_form(): void
    {
        $operator = Operator::factory()->create();
        $twk = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();
        $tiu = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->firstOrFail();
        $tkp = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TKP)->firstOrFail();

        Question::query()->create([
            'sub_material_id' => $twk->id,
            'body' => '<p>Soal khusus TWK</p>',
            'status' => Question::STATUS_DRAFT,
            'created_by' => $operator->id,
        ]);
        Question::query()->create([
            'sub_material_id' => $tiu->id,
            'body' => '<p>Soal khusus TIU</p>',
            'status' => Question::STATUS_DRAFT,
            'created_by' => $operator->id,
        ]);
        Question::query()->create([
            'sub_material_id' => $tkp->id,
            'body' => '<p>Soal khusus TKP</p>',
            'status' => Question::STATUS_DRAFT,
            'created_by' => $operator->id,
        ]);

        // Dashboard renders sidebar dropdown & import & logout
        $this->actingAs($operator, 'operator')
            ->get(route('operator.dashboard'))
            ->assertOk()
            ->assertSee('Bank Soal TWK')
            ->assertSee('Bank Soal TIU')
            ->assertSee('Bank Soal TKP')
            ->assertSee('Import Excel')
            ->assertSee('Keluar');

        // TWK page only shows TWK question + Tambah Soal button
        $this->actingAs($operator, 'operator')
            ->get(route('operator.questions.subtest', 'twk'))
            ->assertOk()
            ->assertSee('Bank Soal TWK')
            ->assertSee('Tambah Soal')
            ->assertSee('Soal khusus TWK')
            ->assertDontSee('Soal khusus TIU')
            ->assertDontSee('Soal khusus TKP');

        // TIU page only shows TIU question
        $this->actingAs($operator, 'operator')
            ->get(route('operator.questions.subtest', 'tiu'))
            ->assertOk()
            ->assertSee('Bank Soal TIU')
            ->assertSee('Soal khusus TIU')
            ->assertDontSee('Soal khusus TWK');

        // TKP page only shows TKP question
        $this->actingAs($operator, 'operator')
            ->get(route('operator.questions.subtest', 'tkp'))
            ->assertOk()
            ->assertSee('Bank Soal TKP')
            ->assertSee('Soal khusus TKP')
            ->assertDontSee('Soal khusus TWK');

        // Tambah soal dibuka dari TWK tetap menyediakan pilihan semua materi (TWK, TIU, TKP)
        $this->actingAs($operator, 'operator')
            ->get(route('operator.questions.create', ['subtest' => 'twk']))
            ->assertOk()
            ->assertSee('TWK - '.$twk->name)
            ->assertSee('TIU - '.$tiu->name)
            ->assertSee('TKP - '.$tkp->name);

        // Import Excel page
        $this->actingAs($operator, 'operator')
            ->get(route('operator.questions.import.show'))
            ->assertOk()
            ->assertSee('Import Soal Excel');
    }

    public function test_operator_can_mark_complete_draft_and_archived_questions_as_ready_and_incomplete_is_rejected(): void
    {
        $operator = Operator::factory()->create();
        $twk = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        // 1. Draft lengkap -> berhasil jadi Siap Dipakai
        $completeDraft = $this->createCompleteQuestion($twk, Question::STATUS_DRAFT, $operator);
        $this->actingAs($operator, 'operator')
            ->patch(route('operator.questions.mark-ready', $completeDraft))
            ->assertSessionHas('status');
        $this->assertSame(Question::STATUS_READY, $completeDraft->fresh()->status);

        // 2. Arsip lengkap -> berhasil jadi Siap Dipakai
        $completeArchived = $this->createCompleteQuestion($twk, Question::STATUS_ARCHIVED, $operator);
        $this->actingAs($operator, 'operator')
            ->patch(route('operator.questions.mark-ready', $completeArchived))
            ->assertSessionHas('status');
        $this->assertSame(Question::STATUS_READY, $completeArchived->fresh()->status);

        // 3. Draft tidak lengkap -> ditolak dan tetap Draft
        $incompleteDraft = Question::query()->create([
            'sub_material_id' => $twk->id,
            'body' => '<p>Draft belum lengkap</p>',
            'status' => Question::STATUS_DRAFT,
            'created_by' => $operator->id,
        ]);
        $this->actingAs($operator, 'operator')
            ->patch(route('operator.questions.mark-ready', $incompleteDraft))
            ->assertSessionHas('error');
        $this->assertSame(Question::STATUS_DRAFT, $incompleteDraft->fresh()->status);
    }

    private function createCompleteQuestion(SubMaterial $subMaterial, string $status, Operator $operator): Question
    {
        $question = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => '<p>Soal lengkap</p>',
            'explanation' => '<p>Pembahasan lengkap</p>',
            'key_master' => '<p>Key master lengkap</p>',
            'status' => $status,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        foreach (QuestionOption::LABELS as $i => $label) {
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $label,
                'body' => "Opsi {$label}",
                'is_correct' => $subMaterial->subtest !== SubMaterial::SUBTEST_TKP && $i === 0,
                'tkp_point' => $subMaterial->subtest === SubMaterial::SUBTEST_TKP ? (5 - $i) : null,
            ]);
        }

        return $question;
    }
}
