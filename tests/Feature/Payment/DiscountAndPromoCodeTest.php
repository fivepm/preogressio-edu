<?php

namespace Tests\Feature\Payment;

use App\Models\Order;
use App\Models\PromoCode;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DiscountAndPromoCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-key-promo',
        ]);
    }

    private function createParticipant(): User
    {
        $user = User::factory()->create([
            'phone' => '6281234567890',
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-promo-1',
        ]);

        $this->withSession(['device_token' => 'tok-promo-1']);

        return $user;
    }

    public function test_admin_can_set_nominal_package_discount_and_catalog_displays_strikethrough_percent_and_final_price(): void
    {
        $admin = ['admin_authenticated' => true];

        // Reject discount_amount > price
        $this->withSession($admin)
            ->post(route('admin.packages.store'), [
                'name' => 'Paket Diskon Invalid',
                'type' => 'cpns',
                'price' => 50000,
                'discount_amount' => 60000,
                'status' => 'draft',
            ])
            ->assertSessionHasErrors('discount_amount');

        // Valid nominal discount: 100.000 - 25.000 = 75.000 (-25%)
        $this->withSession($admin)
            ->post(route('admin.packages.store'), [
                'name' => 'Paket Diskon Nominal',
                'slug' => 'paket-diskon-nominal',
                'type' => 'cpns',
                'price' => 100000,
                'discount_amount' => 25000,
                'status' => 'published',
            ])
            ->assertRedirect(route('admin.packages.index'));

        $package = TryoutPackage::query()->where('slug', 'paket-diskon-nominal')->firstOrFail();
        $this->assertSame(75000, $package->effectivePrice());
        $this->assertSame(25, $package->discountPercentage());

        $user = $this->createParticipant();
        $this->actingAs($user)
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee('Rp 100.000')
            ->assertSee('-25%')
            ->assertSee('Rp 75.000');
    }

    public function test_admin_can_manage_promo_codes(): void
    {
        $admin = ['admin_authenticated' => true];

        $this->withSession($admin)
            ->post(route('admin.promo-codes.store'), [
                'code' => 'skd2026',
                'name' => 'Promo Pembukaan',
                'target_scope' => PromoCode::SCOPE_TRYOUT_PACKAGE,
                'discount_type' => PromoCode::TYPE_NOMINAL,
                'discount_value' => 15000,
                'min_purchase' => 50000,
                'per_user_limit' => 1,
            ])
            ->assertRedirect(route('admin.promo-codes.index'))
            ->assertSessionHas('status');

        $promo = PromoCode::query()->where('code', 'SKD2026')->firstOrFail();
        $this->assertTrue($promo->is_active);

        $this->withSession($admin)
            ->get(route('admin.promo-codes.index'))
            ->assertOk()
            ->assertSee('SKD2026')
            ->assertSee('Paket Try Out');

        $this->withSession($admin)
            ->patch(route('admin.promo-codes.toggle', $promo))
            ->assertRedirect(route('admin.promo-codes.index'));
        $this->assertFalse($promo->fresh()->is_active);

        $this->withSession($admin)
            ->delete(route('admin.promo-codes.destroy', $promo))
            ->assertRedirect(route('admin.promo-codes.index'));
        $this->assertDatabaseMissing('promo_codes', ['id' => $promo->id]);
    }

    public function test_promo_code_respects_target_scope_and_applies_on_checkout_after_package_discount(): void
    {
        $user = $this->createParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Paket SKD Promo Test',
            'slug' => 'paket-skd-promo-test',
            'type' => 'cpns',
            'price' => 100000,
            'discount_amount' => 20000, // effectivePrice = 80.000
            'status' => 'published',
        ]);

        // Promo khusus Bundling -> harus ditolak di Paket Try Out
        PromoCode::query()->create([
            'code' => 'KHUSUSBUNDLE',
            'name' => 'Promo Bundling',
            'target_scope' => PromoCode::SCOPE_BUNDLE,
            'discount_type' => PromoCode::TYPE_NOMINAL,
            'discount_value' => 10000,
            'is_active' => true,
        ]);

        // Promo valid untuk Paket Try Out: 10% dari 80.000 = 8.000 -> bayar 72.000
        PromoCode::query()->create([
            'code' => 'TRYOUT10',
            'name' => 'Diskon 10% Try Out',
            'target_scope' => PromoCode::SCOPE_TRYOUT_PACKAGE,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 10,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        // Cek promo salah peruntukan via endpoint AJAX
        $this->actingAs($user)
            ->postJson(route('packages.promo.check', $package), [
                'promo_code' => 'KHUSUSBUNDLE',
            ])
            ->assertStatus(422)
            ->assertJson(['valid' => false]);

        // Cek promo valid via endpoint AJAX
        $this->actingAs($user)
            ->postJson(route('packages.promo.check', $package), [
                'promo_code' => 'tryout10',
            ])
            ->assertOk()
            ->assertJson([
                'valid' => true,
                'code' => 'TRYOUT10',
                'discount' => 8000,
                'final_amount' => 72000,
            ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response([
                'data' => [
                    'ref' => 'QRS-PROMO-01',
                    'qris_data' => '000201010212...',
                    'admin_fee' => 1000,
                    'grand_total' => 73000,
                    'status' => 'pending',
                    'expired_at' => now()->addMinutes(30)->toIso8601String(),
                ],
            ], 200),
        ]);

        // Checkout dengan promo valid -> Paycraft harus menerima amount = 72000
        $res = $this->actingAs($user)
            ->post(route('packages.checkout', $package), [
                'method' => 'qris',
                'promo_code' => 'TRYOUT10',
            ]);

        $order = Order::query()->firstOrFail();
        $res->assertRedirect(route('orders.show', $order));
        $this->assertSame(80000, $order->original_amount);
        $this->assertSame(8000, $order->promo_discount);
        $this->assertSame(72000, $order->amount);
        $this->assertSame('TRYOUT10', $order->promo_code);

        Http::assertSent(fn (Request $req) => $req['amount'] === 72000);

        $this->actingAs($user)
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Diskon Promo (TRYOUT10)')
            ->assertSee('-Rp 8.000');
    }

    public function test_100_percent_promo_activates_package_immediately_without_calling_paycraft(): void
    {
        $user = $this->createParticipant();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Beasiswa Promo',
            'slug' => 'paket-beasiswa-promo',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        PromoCode::query()->create([
            'code' => 'BEASISWA100',
            'name' => 'Beasiswa Penuh',
            'target_scope' => PromoCode::SCOPE_TRYOUT_PACKAGE,
            'target_package_id' => $package->id,
            'discount_type' => PromoCode::TYPE_PERCENT,
            'discount_value' => 100,
            'per_user_limit' => 1,
            'is_active' => true,
        ]);

        Http::fake();

        $this->actingAs($user)
            ->post(route('packages.checkout', $package), [
                'method' => 'qris',
                'promo_code' => 'BEASISWA100',
            ])
            ->assertRedirect(route('packages.show', $package))
            ->assertSessionHas('status');

        Http::assertNothingSent();
        $this->assertTrue($user->hasActiveEntitlement($package));
        $this->assertDatabaseHas('orders', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'promo_code' => 'BEASISWA100',
            'amount' => 0,
            'status' => Order::STATUS_PAID,
        ]);
    }
}
