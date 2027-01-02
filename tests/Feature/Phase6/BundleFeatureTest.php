<?php

namespace Tests\Feature\Phase6;

use App\Models\Attempt;
use App\Models\Bundle;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\Paycraft\PaycraftWebhookProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BundleFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-bundle-key',
        ]);
    }

    private function createParticipant(string $email = 'peserta@example.com'): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'phone' => '62813'.random_int(10000000, 99999999),
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-bundle-'.random_int(100, 999),
        ]);

        $this->withSession(['device_token' => $user->active_session_token]);

        return $user;
    }

    private function createPackage(string $name, string $status = TryoutPackage::STATUS_PUBLISHED, bool $akbarOnly = false): TryoutPackage
    {
        return TryoutPackage::query()->create([
            'name' => $name,
            'slug' => \Illuminate\Support\Str::slug($name).'-'.random_int(10, 99),
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'access_days' => 30,
            'status' => $status,
            'is_open_for_sale' => $status === TryoutPackage::STATUS_PUBLISHED,
            'is_akbar_only' => $akbarOnly,
        ]);
    }

    public function test_admin_can_crud_bundles_and_cannot_include_akbar_or_draft_on_publish(): void
    {
        $admin = ['admin_authenticated' => true];
        $pkg1 = $this->createPackage('Paket SKD A');
        $pkg2 = $this->createPackage('Paket SKD B');
        $draftPkg = $this->createPackage('Paket Draft', TryoutPackage::STATUS_DRAFT);
        $akbarPkg = $this->createPackage('Paket Akbar Only', TryoutPackage::STATUS_PUBLISHED, true);

        // Tolak paket Akbar
        $this->withSession($admin)
            ->post(route('admin.bundles.store'), [
                'name' => 'Bundling Invalid Akbar',
                'price' => 80000,
                'status' => Bundle::STATUS_DRAFT,
                'package_ids' => [$pkg1->id, $akbarPkg->id],
            ])
            ->assertSessionHasErrors('package_ids');

        // Tolak terbit jika ada paket draft
        $this->withSession($admin)
            ->post(route('admin.bundles.store'), [
                'name' => 'Bundling Invalid Draft',
                'price' => 80000,
                'status' => Bundle::STATUS_PUBLISHED,
                'package_ids' => [$pkg1->id, $draftPkg->id],
            ])
            ->assertSessionHasErrors('status');

        // Buat bundling valid
        $this->withSession($admin)
            ->post(route('admin.bundles.store'), [
                'name' => 'Paket Belajar SKD Lengkap',
                'slug' => 'paket-belajar-skd-lengkap',
                'description' => 'Dua paket try out terbaik.',
                'price' => 100000,
                'discount_amount' => 20000,
                'access_days' => 30,
                'status' => Bundle::STATUS_PUBLISHED,
                'package_ids' => [$pkg1->id, $pkg2->id],
            ])
            ->assertRedirect(route('admin.bundles.index'));

        $bundle = Bundle::query()->where('slug', 'paket-belajar-skd-lengkap')->firstOrFail();
        $this->assertSame(80000, $bundle->effectivePrice());
        $this->assertCount(2, $bundle->packages);

        // Toggle sale
        $this->withSession($admin)
            ->patch(route('admin.bundles.toggle-sale', $bundle))
            ->assertRedirect(route('admin.bundles.index'));
        $this->assertFalse($bundle->fresh()->is_open_for_sale);

        // Hapus bundling tanpa order berhasil
        $this->withSession($admin)
            ->delete(route('admin.bundles.destroy', $bundle))
            ->assertRedirect(route('admin.bundles.index'));
        $this->assertDatabaseMissing('bundles', ['id' => $bundle->id]);
    }

    public function test_bundle_detail_warns_owned_package_shows_progress_and_payment_preserves_longer_access(): void
    {
        $user = $this->createParticipant();
        $pkg1 = $this->createPackage('Try Out SKD 1');
        $pkg2 = $this->createPackage('Try Out SKD 2');

        $longEndsAt = now()->addDays(120)->startOfSecond();
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $pkg1->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now(),
            'ends_at' => $longEndsAt,
        ]);

        // Peserta sudah selesai mengerjakan pkg1 (number = 1)
        Attempt::query()->create([
            'user_id' => $user->id,
            'package_id' => $pkg1->id,
            'number' => 1,
            'status' => Attempt::STATUS_FINISHED,
            'started_at' => now()->subMinutes(50),
            'deadline_at' => now()->addMinutes(50),
            'finished_at' => now()->subMinutes(5),
            'score_twk' => 100,
            'score_tiu' => 120,
            'score_tkp' => 180,
            'score_total' => 400,
            'passed' => true,
            'snapshot' => [],
        ]);

        $bundle = Bundle::query()->create([
            'name' => 'Bundling Hemat SKD',
            'slug' => 'bundling-hemat-skd',
            'price' => 90000,
            'access_days' => 30,
            'status' => Bundle::STATUS_PUBLISHED,
            'is_open_for_sale' => true,
        ]);
        $bundle->packages()->attach([
            $pkg1->id => ['position' => 1],
            $pkg2->id => ['position' => 2],
        ]);

        // Halaman detail menampilkan peringatan paket yang sudah dimiliki & progres 1 / 2 selesai
        $this->actingAs($user)
            ->get(route('bundles.show', $bundle))
            ->assertOk()
            ->assertSee('Perhatian: Kamu sudah memiliki 1 dari 2 paket')
            ->assertSee($pkg1->name)
            ->assertSee('1 / 2 selesai')
            ->assertSee('400');

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response([
                'data' => [
                    'ref' => 'QRS-BND-1',
                    'qris_data' => '000201010212...',
                    'admin_fee' => 1000,
                    'grand_total' => 91000,
                    'status' => 'pending',
                    'expired_at' => now()->addMinutes(30)->toIso8601String(),
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user)
            ->post(route('bundles.checkout', $bundle), [
                'method' => 'qris',
            ]);

        $order = Order::query()->where('bundle_id', $bundle->id)->firstOrFail();
        $res->assertRedirect(route('orders.show', $order));

        // Halaman detail order tidak crash walau package_id null
        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee($bundle->name);

        // Simulasikan status lunas terverifikasi dari Paycraft
        app(PaycraftWebhookProcessor::class)->applyVerifiedProviderState($order, [
            'ref' => 'QRS-BND-1',
            'ref_client' => $order->ref_client,
            'amount' => 90000,
            'grand_total' => 91000,
            'status' => 'paid',
            'total_received' => 91000,
            'raw' => ['status' => 'paid'],
        ]);

        $this->assertTrue($user->hasActiveEntitlement($pkg1));
        $this->assertTrue($user->hasActiveEntitlement($pkg2));
        $ent1 = Entitlement::query()->where('order_id', $order->id)->where('package_id', $pkg1->id)->firstOrFail();
        $this->assertTrue($ent1->ends_at->greaterThanOrEqualTo($longEndsAt));
    }

    public function test_bundle_checkout_supports_100_percent_promo_and_enforces_quota(): void
    {
        $u1 = $this->createParticipant('u1-bnd@example.com');
        $u2 = $this->createParticipant('u2-bnd@example.com');
        $pkg1 = $this->createPackage('TO Promo 1');
        $pkg2 = $this->createPackage('TO Promo 2');

        $bundle = Bundle::query()->create([
            'name' => 'Bundling Beasiswa',
            'slug' => 'bundling-beasiswa',
            'price' => 100000,
            'access_days' => 30,
            'status' => Bundle::STATUS_PUBLISHED,
            'is_open_for_sale' => true,
        ]);
        $bundle->packages()->attach([
            $pkg1->id => ['position' => 1],
            $pkg2->id => ['position' => 2],
        ]);

        PromoCode::query()->create([
            'code' => 'BND100',
            'name' => 'Gratis Bundling',
            'target_scope' => PromoCode::SCOPE_BUNDLE,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 100,
            'usage_limit' => 1,
            'is_active' => true,
        ]);

        Http::fake();

        // User 1 berhasil memakai kuota satu-satunya
        $this->actingAs($u1)
            ->withSession(['device_token' => $u1->active_session_token])
            ->post(route('bundles.checkout', $bundle), [
                'method' => 'qris',
                'promo_code' => 'BND100',
            ])
            ->assertRedirect(route('bundles.show', $bundle));

        Http::assertNothingSent();
        $this->assertTrue($u1->hasActiveEntitlement($pkg1));
        $this->assertTrue($u1->hasActiveEntitlement($pkg2));

        // User 2 ditolak karena kuota sudah habis
        $this->actingAs($u2)
            ->withSession(['device_token' => $u2->active_session_token])
            ->post(route('bundles.checkout', $bundle), [
                'method' => 'qris',
                'promo_code' => 'BND100',
            ])
            ->assertSessionHasErrors('promo_code');

        $this->assertFalse($u2->hasActiveEntitlement($pkg1));
    }
}
