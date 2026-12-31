<?php

namespace Tests\Feature\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentPageAndHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function createParticipant(string $token = 'tok-1'): User
    {
        return User::factory()->create([
            'phone' => '62812'.random_int(10000000, 99999999),
            'gender' => 'L',
            'birth_date' => '2000-01-01',
            'email_verified_at' => now(),
            'active_session_token' => $token,
        ]);
    }

    public function test_va_payment_page_shows_va_number_copy_button_total_and_polling_url(): void
    {
        $user = $this->createParticipant('tok-va');
        $package = TryoutPackage::query()->create([
            'name' => 'Paket VA SKD',
            'slug' => 'paket-va-skd',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-VA-PAGE-1',
            'amount' => 50000,
            'admin_fee' => 4000,
            'grand_total' => 54000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->addHours(12),
        ]);

        $order->payment()->create([
            'method' => Payment::METHOD_VA,
            'bank_code' => 'BRI',
            'ref' => 'VA-REF-100',
            'va_number' => '888811112222',
            'provider_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-va'])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('888811112222')
            ->assertSee('Salin Nomor VA')
            ->assertSee('54.000')
            ->assertSee(route('orders.status', $order));
    }

    public function test_qris_payment_page_shows_qr_data_and_checkout_url(): void
    {
        $user = $this->createParticipant('tok-qris');
        $package = TryoutPackage::query()->create([
            'name' => 'Paket QRIS SKD',
            'slug' => 'paket-qris-skd',
            'type' => 'kedinasan',
            'price' => 100000,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-QRIS-PAGE-1',
            'amount' => 100000,
            'admin_fee' => 1000,
            'grand_total' => 101000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $order->payment()->create([
            'method' => Payment::METHOD_QRIS,
            'ref' => 'QRS-REF-200',
            'qris_data' => '00020101021226610014COM.GO-JEK.WWW01189360091431234567890210G1234567890303UMI52045812530336054061010005802ID5914PROGRESSIO EDU6007JAKARTA6304ABCD',
            'checkout_url' => 'https://paysandbox.craftivelabs.com/checkout/QRS-REF-200',
            'provider_status' => 'pending',
        ]);

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-qris'])
            ->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('data-qris-svg', false)
            ->assertSee('<svg ', false)
            ->assertSee('data-download-qris', false)
            ->assertSee('Unduh Gambar QRIS')
            ->assertSee('Paket QRIS SKD')
            ->assertDontSee('Buka halaman QRIS Paycraft')
            ->assertSee('101.000');
    }

    public function test_participant_can_only_view_own_orders_and_poll_own_status(): void
    {
        $owner = $this->createParticipant('tok-owner');
        $other = $this->createParticipant('tok-other');

        $package = TryoutPackage::query()->create([
            'name' => 'Paket Privasi Order',
            'slug' => 'paket-privasi-order',
            'type' => 'cpns',
            'price' => 60000,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-OWNER-1',
            'amount' => 60000,
            'admin_fee' => 1000,
            'grand_total' => 61000,
            'status' => Order::STATUS_PENDING,
        ]);

        // Pemilik bisa polling dan melihat riwayat
        $this->actingAs($owner)
            ->withSession(['device_token' => 'tok-owner'])
            ->getJson(route('orders.status', $order))
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PENDING,
                'is_pending' => true,
                'is_paid' => false,
                'has_entitlement' => false,
            ]);

        $this->actingAs($owner)
            ->withSession(['device_token' => 'tok-owner'])
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('PRG-OWNER-1');

        // Peserta lain tidak boleh melihat detail, polling, atau riwayat milik pemilik
        $this->actingAs($other)
            ->withSession(['device_token' => 'tok-other'])
            ->get(route('orders.show', $order))
            ->assertForbidden();

        $this->actingAs($other)
            ->withSession(['device_token' => 'tok-other'])
            ->getJson(route('orders.status', $order))
            ->assertForbidden();

        $this->actingAs($other)
            ->withSession(['device_token' => 'tok-other'])
            ->get(route('orders.index'))
            ->assertOk()
            ->assertDontSee('PRG-OWNER-1');
    }

    public function test_owner_can_cancel_pending_order_but_cannot_cancel_paid_or_others_order(): void
    {
        $owner = $this->createParticipant('tok-cancel-owner');
        $other = $this->createParticipant('tok-cancel-other');

        $package = TryoutPackage::query()->create([
            'name' => 'Paket Batal',
            'slug' => 'paket-batal',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        $pendingOrder = Order::query()->create([
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-CANCEL-1',
            'amount' => 50000,
            'admin_fee' => 1000,
            'grand_total' => 51000,
            'status' => Order::STATUS_PENDING,
        ]);

        $paidOrder = Order::query()->create([
            'user_id' => $owner->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-PAID-1',
            'amount' => 50000,
            'admin_fee' => 1000,
            'grand_total' => 51000,
            'status' => Order::STATUS_PAID,
            'paid_at' => now(),
        ]);

        // Peserta lain ditolak 403
        $this->actingAs($other)
            ->withSession(['device_token' => 'tok-cancel-other'])
            ->post(route('orders.cancel', $pendingOrder))
            ->assertForbidden();

        // Pemilik bisa membatalkan order pending -> status menjadi expired (tidak pernah paid)
        $this->actingAs($owner)
            ->withSession(['device_token' => 'tok-cancel-owner'])
            ->post(route('orders.cancel', $pendingOrder))
            ->assertRedirect(route('orders.show', $pendingOrder))
            ->assertSessionHas('status');

        $pendingOrder->refresh();
        $this->assertSame(Order::STATUS_EXPIRED, $pendingOrder->status);
        $this->assertFalse($owner->hasActiveEntitlement($package));
        $this->assertDatabaseHas('audit_logs', [
            'actor_type' => 'user',
            'action' => 'order.cancelled',
            'target_type' => 'order',
            'target_id' => $pendingOrder->id,
        ]);

        // Order lunas tidak dapat dibatalkan
        $this->actingAs($owner)
            ->withSession(['device_token' => 'tok-cancel-owner'])
            ->post(route('orders.cancel', $paidOrder))
            ->assertRedirect(route('orders.show', $paidOrder))
            ->assertSessionHas('error');

        $paidOrder->refresh();
        $this->assertSame(Order::STATUS_PAID, $paidOrder->status);
    }

    public function test_status_endpoint_syncs_paid_status_from_paycraft_and_grants_entitlement(): void
    {
        Cache::flush();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-sync-key',
            'paycraft.paid_statuses' => ['paid', 'completed'],
            'paycraft.qris_status_endpoint' => '/api/v1/payments/qris/{ref}',
        ]);

        $user = $this->createParticipant('tok-sync');
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Sync QRIS',
            'slug' => 'paket-sync-qris',
            'type' => 'cpns',
            'price' => 1000,
            'access_days' => 30,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-SYNC-1',
            'amount' => 1000,
            'admin_fee' => 10,
            'grand_total' => 1010,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->addMinutes(30),
        ]);

        $order->payment()->create([
            'method' => Payment::METHOD_QRIS,
            'ref' => 'QRS-SYNC-1',
            'provider_status' => 'pending',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-SYNC-1' => Http::response([
                'success' => true,
                'data' => [
                    'ref' => 'QRS-SYNC-1',
                    'ref_client' => 'PRG-SYNC-1',
                    'status' => 'paid',
                    'amount' => 1000,
                    'admin_fee' => 10,
                    'grand_total' => 1010,
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-sync'])
            ->getJson(route('orders.status', $order).'?sync=1')
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_PAID,
                'is_pending' => false,
                'is_paid' => true,
                'has_entitlement' => true,
            ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertTrue($user->hasActiveEntitlement($package));
    }

    public function test_overdue_unpaid_order_becomes_expired_not_paid_and_displays_gmt7_time(): void
    {
        Cache::flush();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-exp-key',
            'paycraft.paid_statuses' => ['paid', 'completed'],
            'paycraft.qris_status_endpoint' => '/api/v1/payments/qris/{ref}',
            'progressio.display_timezone' => 'Asia/Jakarta',
        ]);

        $user = $this->createParticipant('tok-exp-tz');
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Waktu Habis',
            'slug' => 'paket-waktu-habis',
            'type' => 'cpns',
            'price' => 50000,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-EXP-TZ-1',
            'amount' => 50000,
            'admin_fee' => 1000,
            'grand_total' => 51000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => now()->subMinutes(5),
        ]);

        $order->payment()->create([
            'method' => Payment::METHOD_QRIS,
            'ref' => 'QRS-EXP-TZ-1',
            'provider_status' => 'pending',
        ]);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-EXP-TZ-1' => Http::response([
                'success' => true,
                'data' => [
                    'ref' => 'QRS-EXP-TZ-1',
                    'ref_client' => 'PRG-EXP-TZ-1',
                    'status' => 'expired',
                    'amount' => 50000,
                    'admin_fee' => 1000,
                    'grand_total' => 51000,
                    'total_received' => 0,
                ],
            ], 200),
        ]);

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-exp-tz'])
            ->getJson(route('orders.status', $order).'?sync=1')
            ->assertOk()
            ->assertJson([
                'status' => Order::STATUS_EXPIRED,
                'is_pending' => false,
                'is_paid' => false,
                'has_entitlement' => false,
            ]);

        $order->refresh();
        $this->assertSame(Order::STATUS_EXPIRED, $order->status);
        $this->assertFalse($user->hasActiveEntitlement($package));

        // Pastikan tampilan waktu transaksi dikonversi dari UTC (GMT+0) ke WIB (GMT+7)
        $futureExpiryUtc = now('UTC')->addDay()->setTime(14, 15, 0);
        $utcOrder = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-TZ-CHECK-1',
            'amount' => 50000,
            'admin_fee' => 1000,
            'grand_total' => 51000,
            'status' => Order::STATUS_PENDING,
            'expires_at' => $futureExpiryUtc,
        ]);
        $utcOrder->forceFill([
            'created_at' => $futureExpiryUtc->copy()->setTime(13, 45, 0),
        ])->save();

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-exp-tz'])
            ->get(route('orders.show', $utcOrder))
            ->assertOk()
            ->assertSee('21:15 WIB');

        $this->actingAs($user)
            ->withSession(['device_token' => 'tok-exp-tz'])
            ->get(route('orders.index'))
            ->assertOk()
            ->assertSee('20:45 WIB');
    }
}
