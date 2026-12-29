<?php

namespace Tests\Feature\Payment;

use App\Models\Entitlement;
use App\Models\Order;
use App\Models\Payment;
use App\Models\TryoutPackage;
use App\Models\User;
use App\Models\WebhookLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookAndEntitlementTest extends TestCase
{
    use RefreshDatabase;

    private string $secret = 'test-webhook-secret-999';

    private string $headerName = 'X-Paycraft-Signature';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'sandbox-api-key-999',
            'paycraft.webhook_secret' => $this->secret,
            'paycraft.webhook_signature_header' => $this->headerName,
            'paycraft.paid_statuses' => ['paid', 'completed'],
            'paycraft.qris_status_endpoint' => '/api/v1/payments/qris/{ref}',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{body: string, signature: string}
     */
    private function signPayload(array $data): array
    {
        $data['signature'] = '';
        $unsigned = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $unsigned, $this->secret);
        $signed = str_replace('"signature":""', '"signature":"'.$sig.'"', $unsigned);

        return ['body' => $signed, 'signature' => $sig];
    }

    private function createOrderWithPayment(string $method, string $ref, string $status = Order::STATUS_PENDING): Order
    {
        $user = User::factory()->create();
        $package = TryoutPackage::query()->create([
            'name' => 'Paket Uji Webhook',
            'slug' => 'paket-uji-webhook-'.strtolower($ref),
            'type' => 'cpns',
            'price' => 100000,
            'access_days' => 30,
            'status' => 'published',
        ]);

        $order = Order::query()->create([
            'user_id' => $user->id,
            'package_id' => $package->id,
            'ref_client' => 'PRG-WH-'.$ref,
            'amount' => 100000,
            'admin_fee' => 1000,
            'grand_total' => 101000,
            'status' => $status,
            'expires_at' => $status === Order::STATUS_EXPIRED ? now()->subHour() : now()->addHour(),
        ]);

        $order->payment()->create([
            'method' => $method,
            'bank_code' => $method === Payment::METHOD_VA ? 'BRI' : null,
            'ref' => $ref,
            'va_number' => $method === Payment::METHOD_VA ? '888800009999' : null,
            'provider_status' => 'pending',
        ]);

        return $order;
    }

    public function test_va_webhook_success_rechecks_paycraft_and_grants_entitlement(): void
    {
        $order = $this->createOrderWithPayment(Payment::METHOD_VA, 'VA-OK-1');

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-OK-1' => Http::response([
                'data' => [
                    'ref' => 'VA-OK-1',
                    'ref_client' => $order->ref_client,
                    'status' => 'paid',
                    'amount' => 100000,
                    'admin_fee' => 1000,
                    'grand_total' => 101000,
                ],
            ], 200),
        ]);

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'VA-OK-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'va',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertOk()->assertJson(['status' => 'paid']);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(1, Entitlement::query()->where('order_id', $order->id)->count());
        $this->assertTrue($order->user->hasActiveEntitlement($order->package));

        $this->assertDatabaseHas('webhook_logs', [
            'channel' => 'va',
            'ref' => 'VA-OK-1',
            'signature_valid' => true,
            'status' => WebhookLog::STATUS_PROCESSED,
        ]);
    }

    public function test_duplicate_webhook_is_idempotent_and_only_creates_one_entitlement(): void
    {
        $order = $this->createOrderWithPayment(Payment::METHOD_QRIS, 'QRS-DUP-1');

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-DUP-1' => Http::response([
                'ref' => 'QRS-DUP-1',
                'ref_client' => $order->ref_client,
                'status' => 'completed',
                'amount' => 100000,
                'grand_total' => 101000,
            ], 200),
        ]);

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'QRS-DUP-1',
            'status' => 'completed',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'qris',
            'timestamp' => time(),
        ]);

        for ($i = 0; $i < 2; $i++) {
            $this->call(
                'POST',
                route('webhooks.paycraft.qris'),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/json',
                    'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
                ],
                $signed['body'],
            )->assertOk();
        }

        $this->assertSame(1, Entitlement::query()->where('order_id', $order->id)->count());
        $this->assertSame(2, WebhookLog::query()->where('ref', 'QRS-DUP-1')->count());
    }

    public function test_qris_without_status_endpoint_marks_needs_review_and_does_not_open_access(): void
    {
        config(['paycraft.qris_status_endpoint' => '']);

        $order = $this->createOrderWithPayment(Payment::METHOD_QRIS, 'QRS-NOCHECK-1');

        Http::fake();

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'QRS-NOCHECK-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'qris',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.qris'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertStatus(202)->assertJson(['status' => 'needs_review']);

        $order->refresh();
        $this->assertSame(Order::STATUS_NEEDS_REVIEW, $order->status);
        $this->assertSame(0, Entitlement::query()->count());
        Http::assertNothingSent();
    }

    public function test_nominal_mismatch_marks_needs_review_without_granting_access(): void
    {
        $order = $this->createOrderWithPayment(Payment::METHOD_VA, 'VA-AMT-1');

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-AMT-1' => Http::response([
                'ref' => 'VA-AMT-1',
                'ref_client' => $order->ref_client,
                'status' => 'paid',
                'amount' => 50000,
                'grand_total' => 51000,
            ], 200),
        ]);

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'VA-AMT-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'va',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertStatus(202)->assertJson(['status' => 'needs_review']);

        $order->refresh();
        $this->assertSame(Order::STATUS_NEEDS_REVIEW, $order->status);
        $this->assertSame(0, Entitlement::query()->count());
    }

    public function test_unknown_ref_is_logged_and_ignored(): void
    {
        Http::fake();

        $signed = $this->signPayload([
            'ref_client' => 'PRG-TIDAK-ADA',
            'ref_system' => 'VA-UNKNOWN-999',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'va',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertOk()->assertJson(['status' => 'ignored']);

        $this->assertDatabaseHas('webhook_logs', [
            'ref' => 'VA-UNKNOWN-999',
            'status' => WebhookLog::STATUS_IGNORED,
        ]);
        $this->assertSame(0, Entitlement::query()->count());
        Http::assertNothingSent();
    }

    public function test_invalid_signature_and_missing_header_config_fail_safely(): void
    {
        $order = $this->createOrderWithPayment(Payment::METHOD_VA, 'VA-SIG-1');

        Http::fake();

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'VA-SIG-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'va',
            'timestamp' => time(),
        ]);

        // Tanda tangan salah
        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => 'signature-palsu',
            ],
            $signed['body'],
        )->assertStatus(401)->assertJson(['status' => 'rejected']);

        // Header name belum dikonfigurasi -> gagal aman
        config(['paycraft.webhook_signature_header' => null]);

        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertStatus(401)->assertJson(['status' => 'rejected']);

        $order->refresh();
        $this->assertSame(Order::STATUS_PENDING, $order->status);
        $this->assertSame(0, Entitlement::query()->count());
        $this->assertSame(2, WebhookLog::query()->where('status', WebhookLog::STATUS_REJECTED)->count());
        Http::assertNothingSent();
    }

    public function test_late_payment_webhook_on_expired_order_still_grants_entitlement(): void
    {
        $order = $this->createOrderWithPayment(Payment::METHOD_VA, 'VA-LATE-1', Order::STATUS_EXPIRED);

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-LATE-1' => Http::response([
                'ref' => 'VA-LATE-1',
                'ref_client' => $order->ref_client,
                'status' => 'paid',
                'amount' => 100000,
                'grand_total' => 101000,
            ], 200),
        ]);

        $signed = $this->signPayload([
            'ref_client' => $order->ref_client,
            'ref_system' => 'VA-LATE-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'type' => 'va',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.va'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
            ],
            $signed['body'],
        )->assertOk()->assertJson(['status' => 'paid']);

        $order->refresh();
        $this->assertSame(Order::STATUS_PAID, $order->status);
        $this->assertTrue($order->user->hasActiveEntitlement($order->package));
    }

    public function test_expired_and_cancelled_webhooks_set_expired_and_zero_received_never_marks_paid(): void
    {
        $expiredOrder = $this->createOrderWithPayment(Payment::METHOD_QRIS, 'QRS-EXP-WH-1');
        $cancelledOrder = $this->createOrderWithPayment(Payment::METHOD_QRIS, 'QRS-CAN-WH-1');
        $zeroReceivedOrder = $this->createOrderWithPayment(Payment::METHOD_QRIS, 'QRS-ZERO-WH-1');

        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-EXP-WH-1' => Http::response([
                'ref' => 'QRS-EXP-WH-1',
                'ref_client' => $expiredOrder->ref_client,
                'status' => 'expired',
                'amount' => 100000,
                'grand_total' => 101000,
                'total_received' => 0,
            ], 200),
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-CAN-WH-1' => Http::response([
                'ref' => 'QRS-CAN-WH-1',
                'ref_client' => $cancelledOrder->ref_client,
                'status' => 'cancelled',
                'amount' => 100000,
                'grand_total' => 101000,
                'total_received' => 0,
            ], 200),
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-ZERO-WH-1' => Http::response([
                'ref' => 'QRS-ZERO-WH-1',
                'ref_client' => $zeroReceivedOrder->ref_client,
                'status' => 'paid',
                'amount' => 100000,
                'grand_total' => 101000,
                'total_received' => 0,
            ], 200),
        ]);

        foreach ([[$expiredOrder, 'QRS-EXP-WH-1', 'expired'], [$cancelledOrder, 'QRS-CAN-WH-1', 'cancelled']] as [$ord, $ref, $st]) {
            $signed = $this->signPayload([
                'ref_client' => $ord->ref_client,
                'ref_system' => $ref,
                'status' => $st,
                'amount' => 100000,
                'grand_total' => 101000,
                'total_received' => 0,
                'type' => 'qris',
                'timestamp' => time(),
            ]);

            $this->call(
                'POST',
                route('webhooks.paycraft.qris'),
                [],
                [],
                [],
                [
                    'CONTENT_TYPE' => 'application/json',
                    'HTTP_X_PAYCRAFT_SIGNATURE' => $signed['signature'],
                ],
                $signed['body'],
            )->assertOk()->assertJson(['status' => 'expired']);

            $ord->refresh();
            $this->assertSame(Order::STATUS_EXPIRED, $ord->status);
            $this->assertFalse($ord->user->hasActiveEntitlement($ord->package));
        }

        // Jika Paycraft melaporkan paid tapi total_received = 0, jangan pernah buka akses
        $signedZero = $this->signPayload([
            'ref_client' => $zeroReceivedOrder->ref_client,
            'ref_system' => 'QRS-ZERO-WH-1',
            'status' => 'paid',
            'amount' => 100000,
            'grand_total' => 101000,
            'total_received' => 0,
            'type' => 'qris',
            'timestamp' => time(),
        ]);

        $this->call(
            'POST',
            route('webhooks.paycraft.qris'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_X_PAYCRAFT_SIGNATURE' => $signedZero['signature'],
            ],
            $signedZero['body'],
        )->assertStatus(202)->assertJson(['status' => 'needs_review']);

        $zeroReceivedOrder->refresh();
        $this->assertSame(Order::STATUS_NEEDS_REVIEW, $zeroReceivedOrder->status);
        $this->assertFalse($zeroReceivedOrder->user->hasActiveEntitlement($zeroReceivedOrder->package));
    }
}
