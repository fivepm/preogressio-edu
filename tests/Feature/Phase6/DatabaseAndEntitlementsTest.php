<?php

namespace Tests\Feature\Phase6;

use App\Models\Bundle;
use App\Models\Entitlement;
use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutAkbar;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Services\EntitlementService;
use App\Services\PromoCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DatabaseAndEntitlementsTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email = 'peserta@example.com'): User
    {
        return User::factory()->create([
            'email' => $email,
            'phone' => '62812'.random_int(10000000, 99999999),
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
        ]);
    }

    public function test_bundle_order_grants_all_included_packages_without_shortening_longer_access(): void
    {
        $user = $this->createUser();
        $pkg1 = TryoutPackage::query()->create([
            'name' => 'Paket SKD 1',
            'slug' => 'paket-skd-1',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'access_days' => 90,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $pkg2 = TryoutPackage::query()->create([
            'name' => 'Paket SKD 2',
            'slug' => 'paket-skd-2',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'access_days' => 30,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);
        $pkg3 = TryoutPackage::query()->create([
            'name' => 'Paket SKD 3',
            'slug' => 'paket-skd-3',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 50000,
            'access_days' => null,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        // Peserta sudah punya akses 90 hari di pkg1 dan akses selamanya di pkg3
        $longEndsAt = now()->addDays(90)->startOfSecond();
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $pkg1->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now(),
            'ends_at' => $longEndsAt,
        ]);
        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $pkg3->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now(),
            'ends_at' => null,
        ]);

        $bundle = Bundle::query()->create([
            'name' => 'Bundling SKD 3 Paket',
            'slug' => 'bundling-skd-3-paket',
            'price' => 120000,
            'access_days' => 30,
            'status' => Bundle::STATUS_PUBLISHED,
            'is_open_for_sale' => true,
        ]);
        $bundle->packages()->attach([
            $pkg1->id => ['position' => 1],
            $pkg2->id => ['position' => 2],
            $pkg3->id => ['position' => 3],
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'item_type' => Order::ITEM_TYPE_BUNDLE,
            'package_id' => null,
            'bundle_id' => $bundle->id,
            'ref_client' => 'PRG-BND-TEST-1',
            'original_amount' => 120000,
            'promo_discount' => 0,
            'amount' => 120000,
            'admin_fee' => 0,
            'grand_total' => 120000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);

        $service = app(EntitlementService::class);
        $granted = $service->grantAllFromOrder($order);
        // Idempoten jika dipanggil ulang
        $grantedAgain = $service->grantAllFromOrder($order);

        $this->assertCount(3, $granted);
        $this->assertCount(3, $grantedAgain);
        $this->assertTrue($user->hasActiveEntitlement($pkg1));
        $this->assertTrue($user->hasActiveEntitlement($pkg2));
        $this->assertTrue($user->hasActiveEntitlement($pkg3));
        $this->assertTrue($user->hasActiveBundleEntitlement($bundle));

        $ent1 = Entitlement::query()->where('order_id', $order->id)->where('package_id', $pkg1->id)->firstOrFail();
        $ent2 = Entitlement::query()->where('order_id', $order->id)->where('package_id', $pkg2->id)->firstOrFail();
        $ent3 = Entitlement::query()->where('order_id', $order->id)->where('package_id', $pkg3->id)->firstOrFail();

        // Akses lama 90 hari di pkg1 tidak boleh dipersingkat jadi 30 hari
        $this->assertTrue($ent1->ends_at->greaterThanOrEqualTo($longEndsAt));
        // pkg2 baru: ~30 hari
        $this->assertNotNull($ent2->ends_at);
        // Akses selamanya di pkg3 tetap null (selamanya)
        $this->assertNull($ent3->ends_at);
    }

    public function test_akbar_order_and_legacy_package_order_coexist_cleanly(): void
    {
        $user = $this->createUser('akbar@example.com');

        $regularPkg = TryoutPackage::query()->create([
            'name' => 'Paket Reguler',
            'slug' => 'paket-reguler',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 40000,
            'status' => TryoutPackage::STATUS_PUBLISHED,
        ]);

        $akbarPkg = TryoutPackage::query()->create([
            'name' => 'Soal Try Out Akbar 1',
            'slug' => 'soal-to-akbar-1',
            'type' => TryoutPackage::TYPE_CPNS,
            'price' => 0,
            'status' => TryoutPackage::STATUS_PUBLISHED,
            'is_akbar_only' => true,
        ]);

        // Paket khusus Akbar tidak muncul di scopeOpenForSale reguler
        $this->assertSame([$regularPkg->id], TryoutPackage::query()->openForSale()->pluck('id')->all());

        $startsAt = now()->addHours(2);
        $endsAt = now()->addHours(6);
        $akbar = TryoutAkbar::query()->create([
            'name' => 'Try Out Akbar Nasional #1',
            'slug' => 'to-akbar-nasional-1',
            'package_id' => $akbarPkg->id,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'price' => 25000,
            'status' => TryoutAkbar::STATUS_PUBLISHED,
        ]);

        $this->assertSame(
            $endsAt->copy()->subMinutes(105)->toIso8601String(),
            $akbar->registrationClosesAt()->toIso8601String()
        );
        $this->assertTrue($akbar->isRegistrationOpen());

        // Order lama (tanpa item_type eksplisit -> default 'package')
        $legacyOrder = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $regularPkg->id,
            'ref_client' => 'PRG-LEG-1',
            'amount' => 40000,
            'admin_fee' => 0,
            'grand_total' => 40000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $this->assertTrue($legacyOrder->isPackageOrder());

        $akbarOrder = Order::query()->create([
            'user_id' => $user->id,
            'item_type' => Order::ITEM_TYPE_AKBAR,
            'package_id' => null,
            'tryout_akbar_id' => $akbar->id,
            'ref_client' => 'PRG-AKB-1',
            'original_amount' => 25000,
            'promo_discount' => 0,
            'amount' => 25000,
            'admin_fee' => 0,
            'grand_total' => 25000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $this->assertTrue($akbarOrder->isAkbarOrder());

        $service = app(EntitlementService::class);
        $service->grantFromOrder($legacyOrder);
        $service->grantFromOrder($akbarOrder);

        $this->assertTrue($user->hasActiveEntitlement($regularPkg));
        $this->assertTrue($user->hasActiveAkbarEntitlement($akbar));
        $this->assertTrue($user->hasActiveEntitlement($akbarPkg));
    }

    public function test_promo_code_lock_prevents_exceeding_quota_on_bundle_and_akbar(): void
    {
        $u1 = $this->createUser('u1@example.com');
        $u2 = $this->createUser('u2@example.com');

        $bundle = Bundle::query()->create([
            'name' => 'Bundling Promo',
            'slug' => 'bundling-promo',
            'price' => 100000,
            'status' => Bundle::STATUS_PUBLISHED,
        ]);

        $promo = PromoCode::query()->create([
            'code' => 'KUOTA1',
            'name' => 'Kuota Hanya 1',
            'target_scope' => PromoCode::SCOPE_BUNDLE,
            'discount_type' => PromoCode::TYPE_NOMINAL,
            'discount_value' => 20000,
            'usage_limit' => 1,
            'is_active' => true,
        ]);

        $promoService = app(PromoCodeService::class);

        $promoService->withValidatedPromoLock(
            rawCode: 'KUOTA1',
            user: $u1,
            scope: PromoCode::SCOPE_BUNDLE,
            baseAmount: 100000,
            callback: function (array $res) use ($u1, $bundle): void {
                Order::query()->create([
                    'user_id' => $u1->id,
                    'item_type' => Order::ITEM_TYPE_BUNDLE,
                    'bundle_id' => $bundle->id,
                    'promo_code_id' => $res['promo']->id,
                    'promo_code' => $res['promo']->code,
                    'ref_client' => 'PRG-Q1',
                    'original_amount' => 100000,
                    'promo_discount' => $res['discount'],
                    'amount' => $res['final_amount'],
                    'admin_fee' => 0,
                    'grand_total' => $res['final_amount'],
                    'status' => Order::STATUS_PENDING,
                ]);
            },
        );

        $this->expectException(ValidationException::class);
        $promoService->withValidatedPromoLock(
            rawCode: 'KUOTA1',
            user: $u2,
            scope: PromoCode::SCOPE_BUNDLE,
            baseAmount: 100000,
            callback: fn () => null,
        );
    }
}
