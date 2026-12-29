<?php

namespace Tests\Feature\Payment;

use App\Models\Entitlement;
use App\Models\Order;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CatalogAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-key-123',
            'paycraft.payment_methods_cache_ttl' => 600,
        ]);
    }

    private function createVerifiedParticipant(): User
    {
        $user = User::factory()->create([
            'phone' => '6281234567890',
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => 'tok-1',
        ]);

        $this->withSession(['device_token' => 'tok-1']);

        return $user;
    }

    public function test_catalog_only_shows_published_packages_and_draft_returns_404(): void
    {
        $user = $this->createVerifiedParticipant();

        $published = TryoutPackage::query()->create([
            'name' => 'Paket Terbit SKD',
            'slug' => 'paket-terbit-skd',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        $draft = TryoutPackage::query()->create([
            'name' => 'Paket Draft Rahasia',
            'slug' => 'paket-draft-rahasia',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'draft',
        ]);

        $this->actingAs($user)
            ->get(route('packages.index'))
            ->assertOk()
            ->assertSee($published->name)
            ->assertDontSee($draft->name);

        $this->actingAs($user)
            ->get(route('packages.show', $draft))
            ->assertNotFound();
    }

    public function test_payment_methods_are_cached_for_10_minutes_and_only_qris_shown_by_default(): void
    {
        $user = $this->createVerifiedParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Paket SKD Premium',
            'slug' => 'paket-skd-premium',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payment-methods' => Http::response([
                'data' => [
                    ['type' => 'va', 'bank_code' => 'BRI', 'name' => 'BRI Virtual Account', 'admin_fee' => 4000],
                    ['type' => 'qris', 'code' => 'QRIS', 'name' => 'QRIS', 'admin_fee' => 1000],
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Buka Paket Try Out')
            ->assertSee('QRIS')
            ->assertSee('Beli Paket')
            ->assertSee('Bayar lebih mudah dari semua m-banking dan e-wallet')
            ->assertDontSee('Biaya admin metode pembayaran')
            ->assertDontSee('BRI Virtual Account');

        $this->actingAs($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('QRIS');

        Http::assertSentCount(1);
    }

    public function test_qris_checkout_page_still_renders_when_payment_methods_api_fails(): void
    {
        $user = $this->createVerifiedParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Paket QRIS Fallback',
            'slug' => 'paket-qris-fallback',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payment-methods' => Http::response(['message' => 'Error'], 500),
        ]);

        $this->actingAs($user)
            ->get(route('packages.show', $package))
            ->assertOk()
            ->assertSee('Beli Paket')
            ->assertDontSee('Daftar metode pembayaran sedang tidak dapat dimuat');
    }

    public function test_checkout_uses_database_price_and_reuses_valid_pending_order(): void
    {
        $user = $this->createVerifiedParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Paket SKD CPNS',
            'slug' => 'paket-skd-cpns',
            'type' => 'cpns',
            'price' => 75000,
            'access_days' => 30,
            'status' => 'published',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response([
                'data' => [
                    'ref' => 'QRS-SYS-001',
                    'qris_data' => '000201010212...',
                    'admin_fee' => 1000,
                    'grand_total' => 76000,
                    'status' => 'pending',
                    'expired_at' => now()->addMinutes(30)->toIso8601String(),
                ],
            ], 200),
        ]);

        // Kirim price palsu di request — harus diabaikan dan tetap memakai 75000 dari DB
        $response1 = $this->actingAs($user)->post(route('packages.checkout', $package), [
            'method' => 'qris',
            'price' => 1000,
            'amount' => 1000,
        ]);

        $order = Order::query()->first();
        $this->assertNotNull($order);
        $this->assertSame(75000, $order->amount);
        $this->assertSame(1000, $order->admin_fee);
        $this->assertSame(76000, $order->grand_total);
        $response1->assertRedirect(route('orders.show', $order));

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://paysandbox.craftivelabs.com/api/v1/payments/qris'
                && $request['amount'] === 75000;
        });

        // Checkout kedua untuk paket dan metode sama harus memakai ulang order pending yang ada
        $response2 = $this->actingAs($user)->post(route('packages.checkout', $package), [
            'method' => 'qris',
        ]);

        $response2->assertRedirect(route('orders.show', $order));
        $this->assertSame(1, Order::query()->count());
        Http::assertSentCount(1);

        // Metode VA ditolak saat hanya QRIS yang diaktifkan
        $this->actingAs($user)
            ->post(route('packages.checkout', $package), [
                'method' => 'va',
                'bank_code' => 'BRI',
            ])
            ->assertSessionHasErrors('method');
    }

    public function test_checkout_rejects_package_with_active_entitlement(): void
    {
        $user = $this->createVerifiedParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Paket Sudah Dimiliki',
            'slug' => 'paket-sudah-dimiliki',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        Entitlement::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_ADMIN,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->addDays(10),
        ]);

        Http::fake();

        $this->actingAs($user)
            ->post(route('packages.checkout', $package), [
                'method' => 'qris',
            ])
            ->assertRedirect(route('packages.show', $package))
            ->assertSessionHas('error');

        $this->assertSame(0, Order::query()->count());
        Http::assertNothingSent();
    }

    public function test_free_package_grants_entitlement_directly_without_creating_order(): void
    {
        $user = $this->createVerifiedParticipant();

        $package = TryoutPackage::query()->create([
            'name' => 'Try Out Gratis SKD',
            'slug' => 'try-out-gratis-skd',
            'type' => 'kedinasan',
            'price' => 0,
            'access_days' => null,
            'status' => 'published',
        ]);

        Http::fake();

        $this->actingAs($user)
            ->post(route('packages.checkout', $package))
            ->assertRedirect(route('packages.show', $package))
            ->assertSessionHas('status');

        $this->assertSame(0, Order::query()->count());
        $this->assertTrue($user->hasActiveEntitlement($package));
        $this->assertDatabaseHas('entitlements', [
            'user_id' => $user->id,
            'package_id' => $package->id,
            'source' => Entitlement::SOURCE_FREE,
            'order_id' => null,
        ]);
        Http::assertNothingSent();
    }
}
