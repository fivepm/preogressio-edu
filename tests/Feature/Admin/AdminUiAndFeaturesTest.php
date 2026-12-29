<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\SubMaterial;
use App\Models\TryoutPackage;
use App\Models\User;
use Database\Seeders\SubMaterialSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUiAndFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SubMaterialSeeder::class);
    }

    public function test_admin_pages_render_sidebar_and_separate_transactions_entitlements_and_create_package(): void
    {
        $session = ['admin_authenticated' => true];

        config()->set('progressio.admin.name', 'Admin Utama Progressio');
        config()->set('progressio.admin.username', 'rahasia_login_admin');

        $this->withSession($session)
            ->get(route('admin.operators.index'))
            ->assertOk()
            ->assertSee('Admin Utama Progressio')
            ->assertDontSee('rahasia_login_admin')
            ->assertSee('Tambah Operator')
            ->assertSee('Keluar Admin')
            ->assertSee('Sub Materi')
            ->assertSee('Hak Akses');

        $this->withSession($session)
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Tambah Paket Try Out')
            ->assertSee('Keluar Admin');

        $this->withSession($session)
            ->get(route('admin.packages.create'))
            ->assertOk()
            ->assertSee('Informasi Paket Baru');

        $this->withSession($session)
            ->get(route('admin.transactions.index'))
            ->assertOk()
            ->assertSee('Transaksi')
            ->assertDontSee('Beri Hak Akses Manual');

        $this->withSession($session)
            ->get(route('admin.entitlements.index'))
            ->assertOk()
            ->assertSee('Hak Akses Peserta')
            ->assertSee('Beri Hak Akses');
    }

    public function test_admin_can_crud_sub_materials_with_question_usage_protection(): void
    {
        $session = ['admin_authenticated' => true];

        // Create
        $this->withSession($session)
            ->post(route('admin.sub-materials.store'), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'name' => 'Wawasan Nusantara Baru',
            ])
            ->assertRedirect(route('admin.sub-materials.index', ['subtest' => 'twk']))
            ->assertSessionHas('status');

        $sm = SubMaterial::query()->where('name', 'Wawasan Nusantara Baru')->firstOrFail();

        // Duplicate rejected
        $this->withSession($session)
            ->post(route('admin.sub-materials.store'), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'name' => 'Wawasan Nusantara Baru',
            ])
            ->assertSessionHasErrors('name');

        // Update allowed (both subtest and name when 0 questions)
        $this->withSession($session)
            ->put(route('admin.sub-materials.update', $sm), [
                'subtest' => SubMaterial::SUBTEST_TIU,
                'name' => 'Logika Silogisme',
            ])
            ->assertRedirect(route('admin.sub-materials.index', ['subtest' => 'tiu']))
            ->assertSessionHas('status');

        $sm->refresh();
        $this->assertSame(SubMaterial::SUBTEST_TIU, $sm->subtest);
        $this->assertSame('Logika Silogisme', $sm->name);

        // Attach a question -> subtest locked on update, delete blocked
        $question = $this->createReadyQuestion($sm, 'Soal uji proteksi');

        $this->withSession($session)
            ->put(route('admin.sub-materials.update', $sm), [
                'subtest' => SubMaterial::SUBTEST_TKP,
                'name' => 'Logika Silogisme Lanjutan',
            ])
            ->assertRedirect(route('admin.sub-materials.index', ['subtest' => 'tiu']))
            ->assertSessionHas('status');

        $sm->refresh();
        $this->assertSame(SubMaterial::SUBTEST_TIU, $sm->subtest);
        $this->assertSame('Logika Silogisme Lanjutan', $sm->name);

        $this->withSession($session)
            ->delete(route('admin.sub-materials.destroy', $sm))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('sub_materials', ['id' => $sm->id]);

        // Remove question -> delete succeeds
        $question->delete();
        $this->withSession($session)
            ->delete(route('admin.sub-materials.destroy', $sm))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('sub_materials', ['id' => $sm->id]);
    }

    public function test_random_question_picker_prioritizes_unused_then_least_used_questions_per_sub_material(): void
    {
        $session = ['admin_authenticated' => true];

        $packageA = TryoutPackage::query()->create([
            'name' => 'Paket A',
            'slug' => 'paket-a',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);
        $packageB = TryoutPackage::query()->create([
            'name' => 'Paket B',
            'slug' => 'paket-b',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);
        $targetPackage = TryoutPackage::query()->create([
            'name' => 'Paket Target',
            'slug' => 'paket-target',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        $sm1 = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->orderBy('id')->firstOrFail();
        $sm2 = SubMaterial::query()->where('subtest', SubMaterial::SUBTEST_TWK)->where('id', '!=', $sm1->id)->firstOrFail();

        // Sub material 1:
        // qUsedTwice is in 2 packages (A & B)
        // qUsedOnce is in 1 package (A)
        // qUnused1, qUnused2 are in 0 packages
        $qUsedTwice = $this->createReadyQuestion($sm1, 'Dipakai 2x');
        $qUsedOnce = $this->createReadyQuestion($sm1, 'Dipakai 1x');
        $qUnused1 = $this->createReadyQuestion($sm1, 'Belum dipakai 1');
        $qUnused2 = $this->createReadyQuestion($sm1, 'Belum dipakai 2');

        $packageA->questions()->attach($qUsedTwice->id, ['position' => 1]);
        $packageB->questions()->attach($qUsedTwice->id, ['position' => 1]);
        $packageA->questions()->attach($qUsedOnce->id, ['position' => 2]);

        // Sub material 2: 2 unused questions
        $qSm2A = $this->createReadyQuestion($sm2, 'SM2 A');
        $qSm2B = $this->createReadyQuestion($sm2, 'SM2 B');

        // Request 3 from sm1 (must pick both unused + qUsedOnce, NOT qUsedTwice) and 1 from sm2
        $this->withSession($session)
            ->post(route('admin.packages.questions.random', $targetPackage), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'counts' => [
                    $sm1->id => 3,
                    $sm2->id => 1,
                ],
            ])
            ->assertRedirect(route('admin.packages.questions.edit', ['package' => $targetPackage, 'subtest' => 'twk']))
            ->assertSessionHas('status');

        $attachedIds = $targetPackage->questions()->pluck('questions.id')->all();
        $this->assertCount(4, $attachedIds);
        $this->assertContains($qUnused1->id, $attachedIds);
        $this->assertContains($qUnused2->id, $attachedIds);
        $this->assertContains($qUsedOnce->id, $attachedIds);
        $this->assertNotContains($qUsedTwice->id, $attachedIds);
        $this->assertTrue(in_array($qSm2A->id, $attachedIds, true) || in_array($qSm2B->id, $attachedIds, true));

        // Request more than available for sm1 -> rejected with error
        $this->withSession($session)
            ->post(route('admin.packages.questions.random', $targetPackage), [
                'subtest' => SubMaterial::SUBTEST_TWK,
                'counts' => [
                    $sm1->id => 5,
                ],
            ])
            ->assertSessionHas('error');

        $this->assertSame(4, $targetPackage->questions()->count());
    }

    public function test_admin_packages_table_only_counts_paid_orders(): void
    {
        $user = User::factory()->create();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Hitung Paid',
            'slug' => 'paket-hitung-paid',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);

        Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-PAID-1',
            'amount' => 50000,
            'admin_fee' => 1000,
            'grand_total' => 51000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);

        foreach ([Order::STATUS_PENDING, Order::STATUS_EXPIRED, Order::STATUS_CANCELLED, Order::STATUS_FAILED] as $idx => $status) {
            Order::query()->create([
                'user_id' => $user->id,
                'package_id' => $package->id,
                'ref_client' => "PRG-NONPAID-{$idx}",
                'amount' => 50000,
                'admin_fee' => 1000,
                'grand_total' => 51000,
                'status' => $status,
            ]);
        }

        $this->withSession(['admin_authenticated' => true])
            ->get(route('admin.packages.index'))
            ->assertOk()
            ->assertSee('Paket Hitung Paid')
            ->assertSee('1 order / 0 akses');
    }

    private function createReadyQuestion(SubMaterial $subMaterial, string $text): Question
    {
        $question = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => "<p>{$text}</p>",
            'explanation' => '<p>Pembahasan</p>',
            'key_master' => '<p>Key Master</p>',
            'status' => Question::STATUS_READY,
        ]);

        foreach (QuestionOption::LABELS as $idx => $label) {
            QuestionOption::query()->create([
                'question_id' => $question->id,
                'label' => $label,
                'body' => "Opsi {$label}",
                'is_correct' => $subMaterial->subtest !== SubMaterial::SUBTEST_TKP && $idx === 0,
                'tkp_point' => $subMaterial->subtest === SubMaterial::SUBTEST_TKP ? (5 - $idx) : null,
            ]);
        }

        return $question;
    }
}
