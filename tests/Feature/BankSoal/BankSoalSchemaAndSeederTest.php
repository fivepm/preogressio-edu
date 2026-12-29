<?php

namespace Tests\Feature\BankSoal;

use App\Models\Operator;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BankSoalSchemaAndSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_bank_soal_tables_and_passing_grade_columns_exist(): void
    {
        $this->assertTrue(Schema::hasColumns('sub_materials', ['id', 'subtest', 'name']));
        $this->assertTrue(Schema::hasColumns('questions', [
            'id',
            'sub_material_id',
            'body',
            'image',
            'explanation',
            'key_master',
            'explanation_image',
            'status',
            'created_by',
            'updated_by',
        ]));
        $this->assertTrue(Schema::hasColumns('question_options', [
            'id',
            'question_id',
            'label',
            'body',
            'image',
            'is_correct',
            'tkp_point',
        ]));
        $this->assertTrue(Schema::hasColumns('package_question', [
            'id',
            'package_id',
            'question_id',
            'position',
        ]));
        $this->assertTrue(Schema::hasColumns('tryout_packages', [
            'passing_twk',
            'passing_tiu',
            'passing_tkp',
        ]));
    }

    public function test_sub_material_seeder_is_idempotent_and_seeds_exact_default_sub_materials(): void
    {
        $this->seed(SubMaterialSeeder::class);
        $this->seed(SubMaterialSeeder::class);

        $this->assertSame(14, SubMaterial::query()->count());
        $this->assertSame(5, SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->count());
        $this->assertSame(3, SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TIU)->count());
        $this->assertSame(6, SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TKP)->count());
    }

    public function test_tryout_package_applies_default_passing_grades_per_type(): void
    {
        $cpns = TryoutPackage::query()->create([
            'name' => 'Try Out CPNS 1',
            'slug' => 'to-cpns-1',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 25000,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        $kedinasan = TryoutPackage::query()->create([
            'name' => 'Try Out Kedinasan 1',
            'slug' => 'to-kedinasan-1',
            'type' => TryoutPackage::TYPE_KEDINASAN,
            'price' => 25000,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        $custom = TryoutPackage::query()->create([
            'name' => 'Try Out Custom',
            'slug' => 'to-custom',
            'type' => TryoutPackage::TYPE_CPNS,
            'passing_twk' => 70,
            'passing_tiu' => 85,
            'passing_tkp' => 170,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        $this->assertSame([65, 80, 166], [$cpns->passing_twk, $cpns->passing_tiu, $cpns->passing_tkp]);
        $this->assertSame([65, 80, 156], [$kedinasan->passing_twk, $kedinasan->passing_tiu, $kedinasan->passing_tkp]);
        $this->assertSame([70, 85, 170], [$custom->passing_twk, $custom->passing_tiu, $custom->passing_tkp]);
    }

    public function test_question_relations_and_package_question_unique_constraints(): void
    {
        $this->seed(SubMaterialSeeder::class);

        $operator = Operator::factory()->create();
        $subMaterial = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        $question = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => '<p>Contoh soal TWK</p>',
            'explanation' => '<p>Pembahasan</p>',
            'key_master' => '<p>Kata kunci</p>',
            'status' => Question::STATUS_READY,
            'created_by' => $operator->id,
            'updated_by' => $operator->id,
        ]);

        foreach (QuestionOption::LABELS as $index => $label) {
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $label,
                'body' => "Pilihan {$label}",
                'is_correct' => $index === 0,
            ]);
        }

        $package = TryoutPackage::query()->create([
            'name' => 'Paket Uji',
            'slug' => 'paket-uji',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        $package->questions()->attach($question->id, ['position' => 1]);

        $this->assertSame($operator->id, $question->creator->id);
        $this->assertSame(5, $question->options()->count());
        $this->assertSame(1, $package->questions()->count());
        $this->assertFalse($question->canBeDeleted());
        $this->assertTrue($question->canBeEdited());

        $this->expectException(QueryException::class);
        $package->questions()->attach($question->id, ['position' => 2]);
    }
}
