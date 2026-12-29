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
use Tests\TestCase;

class AdminPackageCompositionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
    }

    public function test_non_admin_cannot_access_package_question_composer(): void
    {
        $package = $this->createDraftPackage();
        $operator = Operator::factory()->create();
        $user = User::factory()->create();

        $this->get(route('admin.packages.questions.edit', $package))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($operator, 'operator')
            ->get(route('admin.packages.questions.edit', $package))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($user, 'web')
            ->get(route('admin.packages.questions.edit', $package))
            ->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_compose_110_ready_questions_with_exact_positions_and_publish(): void
    {
        $package = $this->createDraftPackage();

        $twkIds = $this->createReadyQuestions(SubMaterial::SUBTEST_TWK, 30);
        $tiuIds = $this->createReadyQuestions(SubMaterial::SUBTEST_TIU, 35);
        $tkpIds = $this->createReadyQuestions(SubMaterial::SUBTEST_TKP, 45);

        // Tidak boleh terbit sebelum 110 soal lengkap
        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.publish', $package))
            ->assertSessionHas('error');
        $this->assertSame(TryoutPackage::STATUS_DRAFT, $package->fresh()->status);

        // Tambah TWK, TIU, TKP
        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.questions.attach', $package), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'question_ids' => $twkIds,
            ])
            ->assertSessionHas('status');

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.questions.attach', $package), [
                'subtest' => SubMaterial::SUBTEST_TIU,
                'question_ids' => $tiuIds,
            ])
            ->assertSessionHas('status');

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.questions.attach', $package), [
                'subtest' => SubMaterial::SUBTEST_TKP,
                'question_ids' => $tkpIds,
            ])
            ->assertSessionHas('status');

        // Verifikasi posisi: TWK 1-30, TIU 31-65, TKP 66-110
        $positions = $package->questions()->get()->mapWithKeys(
            fn (Question $q) => [$q->pivot->position => $q->subMaterial->subtest]
        );
        $this->assertCount(110, $positions);
        $this->assertSame(SubMaterial::SUBTEST_TWK, $positions[1]);
        $this->assertSame(SubMaterial::SUBTEST_TWK, $positions[30]);
        $this->assertSame(SubMaterial::SUBTEST_TIU, $positions[31]);
        $this->assertSame(SubMaterial::SUBTEST_TIU, $positions[65]);
        $this->assertSame(SubMaterial::SUBTEST_TKP, $positions[66]);
        $this->assertSame(SubMaterial::SUBTEST_TKP, $positions[110]);

        // Reorder dua soal pertama TWK
        $firstId = $twkIds[0];
        $secondId = $twkIds[1];
        $this->withSession(['admin_authenticated' => true])
            ->put(route('admin.packages.questions.reorder', $package), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'move_question_id' => $firstId,
                'direction' => 'down',
            ])
            ->assertSessionHas('status');

        $this->assertSame($secondId, $package->questions()->wherePivot('position', 1)->first()->id);
        $this->assertSame($firstId, $package->questions()->wherePivot('position', 2)->first()->id);

        // Terbitkan paket
        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.publish', $package))
            ->assertSessionHas('status');
        $this->assertSame(TryoutPackage::STATUS_PUBLISHED, $package->fresh()->status);

        // Paket terbit: tidak boleh hapus/tambah/ubah urutan soal
        $this->withSession(['admin_authenticated' => true])
            ->delete(route('admin.packages.questions.detach', [$package, $firstId]))
            ->assertSessionHas('error');
        $this->assertSame(110, $package->questions()->count());

        // Peserta punya akses lalu paket dikembalikan ke draft: akses peserta tetap utuh
        $user = User::factory()->create();
        $entitlement = Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addDays(30),
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.unpublish', $package))
            ->assertSessionHas('status');

        $this->assertSame(TryoutPackage::STATUS_DRAFT, $package->fresh()->status);
        $this->assertTrue($entitlement->fresh()->isActive());
    }

    public function test_draft_question_cannot_be_attached_and_update_draft_to_published_requires_110_ready(): void
    {
        $package = $this->createDraftPackage();
        $twk = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->firstOrFail();

        $draftQuestion = Question::query()->create([
            'sub_material_id' => $twk->id,
            'body' => '<p>Belum siap</p>',
            'status' => Question::STATUS_DRAFT,
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->post(route('admin.packages.questions.attach', $package), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'question_ids' => [$draftQuestion->id],
            ])
            ->assertSessionHas('error');

        $this->assertSame(0, $package->questions()->count());

        // Update draft -> published via halaman edit paket ditolak jika belum 110 soal
        $this->withSession(['admin_authenticated' => true])
            ->put(route('admin.packages.update', $package), [
                'name' => $package->name,
                'slug' => $package->slug,
                'type' => $package->type,
                'passing_twk' => 65,
                'passing_tiu' => 80,
                'passing_tkp' => 166,
                'price' => 0,
                'access_days' => '',
                'status' => TryoutPackage::STATUS_PUBLISHED,
            ])
            ->assertSessionHasErrors(['status']);

        $this->assertSame(TryoutPackage::STATUS_DRAFT, $package->fresh()->status);
    }

    public function test_legacy_published_package_from_phase_2_is_reported_and_not_auto_reverted(): void
    {
        $legacy = TryoutPackage::query()->create([
            'name' => 'Paket Warisan Fase 2',
            'slug' => 'paket-warisan-fase-2',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Paket Warisan Fase 2')
            ->assertSee('belum lengkap 30/35/45');

        $this->assertSame(TryoutPackage::STATUS_PUBLISHED, $legacy->fresh()->status);
    }

    private function createDraftPackage(): TryoutPackage
    {
        return TryoutPackage::query()->create([
            'name' => 'Paket Uji Komposisi',
            'slug' => 'paket-uji-komposisi',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);
    }

    /**
     * @return list<int>
     */
    private function createReadyQuestions(string $subtest, int $count): array
    {
        $subMaterial = SubMaterial::query()->where('subtest', $subtest)->firstOrFail();
        $ids = [];

        for ($i = 1; $i <= $count; $i++) {
            $question = Question::query()->create([
                'sub_material_id' => $subMaterial->id,
                'body' => "<p>Soal {$subtest} #{$i}</p>",
                'explanation' => '<p>Pembahasan</p>',
                'key_master' => '<p>Key Master</p>',
                'status' => Question::STATUS_READY,
            ]);

            foreach (QuestionOption::LABELS as $idx => $label) {
                QuestionOption::query()->create([
                    'question_id' => $question->id,
                    'label' => $label,
                    'body' => "Opsi {$label}",
                    'is_correct' => $subtest !== SubMaterial::SUBTEST_TKP && $idx === 0,
                    'tkp_point' => $subtest === SubMaterial::SUBTEST_TKP ? (5 - $idx) : null,
                ]);
            }

            $ids[] = $question->id;
        }

        return $ids;
    }
}
