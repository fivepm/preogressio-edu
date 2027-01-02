<?php

namespace Tests\Feature\Phase6;

use App\Models\Attempt;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Question;
use App\Models\SubMaterial;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\PackageCompositionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdminTryoutAkbarTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $name, string $email, string $phone): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
        ]);
    }

    public function test_admin_can_crud_akbar_and_cannot_delete_when_has_registrants(): void
    {
        $admin = ['admin_authenticated' => true];

        $pkg = TryoutPackage::query()->create([
            'name' => 'Paket Soal Akbar #1',
            'slug' => 'paket-soal-akbar-1',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        // Buat Akbar
        $this->withSession($admin)
            ->post(route('admin.akbars.store'), [
                'name' => 'Try Out Akbar Nasional 2027',
                'slug' => 'to-akbar-nasional-2027',
                'description' => 'Event akbar nasional.',
                'package_id' => $pkg->id,
                'starts_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'ends_at' => now()->addDays(2)->addHours(6)->format('Y-m-d\TH:i'),
                'price' => 25000,
                'discount_amount' => 5000,
                'status' => TryoutAkbar::STATUS_PUBLISHED,
            ])
            ->assertRedirect(route('admin.akbars.index'));

        $akbar = TryoutAkbar::query()->where('slug', 'to-akbar-nasional-2027')->firstOrFail();
        $this->assertTrue($pkg->fresh()->isAkbarOnly());
        $this->assertSame(20000, $akbar->effectivePrice());

        // Daftar Akbar tampil
        $this->withSession($admin)
            ->get(route('admin.akbars.index'))
            ->assertOk()
            ->assertSee('Try Out Akbar Nasional 2027');

        // Tambah pendaftar ber-entitlement
        $user = $this->createUser('Budi Santoso', 'budi@example.com', '6281234560001');
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'tryout_akbar_id' => $akbar->id,
            'source' => Entitlement::SOURCE_FREE,
            'starts_at' => now(),
            'ends_at' => null,
        ]);

        // Tidak bisa dihapus karena sudah ada pendaftar
        $this->withSession($admin)
            ->delete(route('admin.akbars.destroy', $akbar))
            ->assertRedirect(route('admin.akbars.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('tryout_akbars', ['id' => $akbar->id]);

        // Akbar baru tanpa pendaftar bisa dihapus
        $pkg2 = TryoutPackage::query()->create([
            'name' => 'Paket Soal Akbar #2',
            'slug' => 'paket-soal-akbar-2',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
        ]);
        $akbar2 = TryoutAkbar::query()->create([
            'name' => 'Akbar Draft',
            'slug' => 'akbar-draft',
            'package_id' => $pkg2->id,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(4),
            'price' => 15000,
            'status' => TryoutAkbar::STATUS_DRAFT,
        ]);

        $this->withSession($admin)
            ->delete(route('admin.akbars.destroy', $akbar2))
            ->assertRedirect(route('admin.akbars.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('tryout_akbars', ['id' => $akbar2->id]);
    }

    public function test_admin_akbar_detail_lists_only_entitlement_registrants_with_search_and_exam_status(): void
    {
        $admin = ['admin_authenticated' => true];
        $pkg = TryoutPackage::query()->create([
            'name' => 'Paket Soal Akbar Detail',
            'slug' => 'paket-soal-akbar-detail',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
            'is_akbar_only' => true,
        ]);
        $akbar = TryoutAkbar::query()->create([
            'name' => 'Try Out Akbar Detail',
            'slug' => 'to-akbar-detail',
            'package_id' => $pkg->id,
            'starts_at' => now()->subHour(),
            'ends_at' => now()->addHours(3),
            'price' => 30000,
            'status' => TryoutAkbar::STATUS_PUBLISHED,
        ]);

        // 1. Pendaftar lunas pakai voucher
        $paidUser = $this->createUser('Ani Wijaya', 'ani@example.com', '6281200001111');
        $paidOrder = Order::query()->create([
            'user_id' => $paidUser->id,
            'item_type' => Order::ITEM_TYPE_AKBAR,
            'tryout_akbar_id' => $akbar->id,
            'promo_code' => 'AKBARHEMAT',
            'ref_client' => 'PRG-AKB-PAID-1',
            'original_amount' => 30000,
            'promo_discount' => 10000,
            'amount' => 20000,
            'admin_fee' => 1000,
            'grand_total' => 21000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);
        Entitlement::query()->create([
            'user_id' => $paidUser->id,
            'package_id' => $pkg->id,
            'tryout_akbar_id' => $akbar->id,
            'order_id' => $paidOrder->id,
            'source' => Entitlement::SOURCE_ORDER,
            'starts_at' => now(),
        ]);
        Attempt::query()->create([
            'user_id' => $paidUser->id,
            'package_id' => $pkg->id,
            'number' => 1,
            'status' => Attempt::STATUS_FINISHED,
            'started_at' => now()->subMinutes(40),
            'deadline_at' => now()->addMinutes(60),
            'finished_at' => now()->subMinutes(10),
            'score_twk' => 95,
            'score_tiu' => 115,
            'score_tkp' => 185,
            'score_total' => 395,
            'passed' => true,
            'snapshot' => [],
        ]);

        // 2. User dengan order PENDING (BUKAN pendaftar!)
        $pendingUser = $this->createUser('Pending User', 'pending@example.com', '6281200002222');
        Order::query()->create([
            'user_id' => $pendingUser->id,
            'item_type' => Order::ITEM_TYPE_AKBAR,
            'tryout_akbar_id' => $akbar->id,
            'ref_client' => 'PRG-AKB-PEND-1',
            'original_amount' => 30000,
            'promo_discount' => 0,
            'amount' => 30000,
            'admin_fee' => 0,
            'grand_total' => 30000,
            'status' => Order::STATUS_PENDING,
        ]);

        $this->withSession($admin)
            ->get(route('admin.akbars.show', $akbar))
            ->assertOk()
            ->assertSee('Ani Wijaya')
            ->assertSee('ani@example.com')
            ->assertSee('6281200001111')
            ->assertSee('AKBARHEMAT')
            ->assertSee('Rp 21.000')
            ->assertSee('Selesai (Skor 395)')
            ->assertDontSee('Pending User');

        // Pencarian berdasarkan kode voucher
        $this->withSession($admin)
            ->get(route('admin.akbars.show', ['akbar' => $akbar, 'q' => 'AKBARHEMAT']))
            ->assertOk()
            ->assertSee('Ani Wijaya');
    }

    public function test_akbar_questions_cannot_be_shared_with_other_packages(): void
    {
        $subMaterial = SubMaterial::query()->create([
            'subtest' => SubMaterial::SUBTEST_TWK,
            'name' => 'Nasionalisme',
        ]);

        $q1 = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => '<p>Soal eksklusif Akbar</p>',
            'correct_option' => 'A',
            'explanation' => '<p>Pembahasan</p>',
            'status' => Question::STATUS_READY,
        ]);

        $q2 = Question::query()->create([
            'sub_material_id' => $subMaterial->id,
            'body' => '<p>Soal reguler</p>',
            'correct_option' => 'B',
            'explanation' => '<p>Pembahasan</p>',
            'status' => Question::STATUS_READY,
        ]);

        $akbarPkg = TryoutPackage::query()->create([
            'name' => 'Paket Akbar Eksklusif',
            'slug' => 'paket-akbar-eksklusif',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_DRAFT,
            'is_akbar_only' => true,
        ]);

        $regularPkg = TryoutPackage::query()->create([
            'name' => 'Paket Reguler Biasa',
            'slug' => 'paket-reguler-biasa',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'status' => TryoutPackage::STATUS_DRAFT,
            'is_akbar_only' => false,
        ]);

        $composition = app(PackageCompositionService::class);
        $composition->attachQuestions($akbarPkg, [$q1->id]);
        $composition->attachQuestions($regularPkg, [$q2->id]);

        // Soal Akbar tidak boleh masuk paket reguler
        try {
            $composition->attachQuestions($regularPkg, [$q1->id]);
            $this->fail('Seharusnya soal Akbar ditolak di paket reguler.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('question_ids', $e->errors());
        }

        // Soal yang sudah dipakai paket reguler tidak boleh masuk paket Akbar
        try {
            $composition->attachQuestions($akbarPkg, [$q2->id]);
            $this->fail('Seharusnya soal paket reguler ditolak di paket Akbar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('question_ids', $e->errors());
        }
    }
}
