<?php

namespace Tests\Feature\Payment;

use App\Models\Order;
use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
