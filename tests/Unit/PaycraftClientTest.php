<?php

namespace Tests\Unit;

use App\Services\Paycraft\PaycraftClient;
use App\Services\Paycraft\PaycraftException;
use App\Services\Paycraft\PaycraftWebhookVerifier;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaycraftClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'paycraft.base_url' => 'https://paysandbox.craftivelabs.com',
            'paycraft.api_key' => 'secret-sandbox-api-key-123',
            'paycraft.webhook_secret' => 'secret-webhook-key-456',
            'paycraft.webhook_signature_header' => 'X-Paycraft-Signature',
        ]);
    }

    public function test_get_payment_methods_sends_bearer_token(): void
    {
        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payment-methods' => Http::response([
                'data' => [
                    ['code' => 'BRI', 'type' => 'va', 'name' => 'BRI Virtual Account', 'admin_fee' => 4000],
                    ['code' => 'QRIS', 'type' => 'qris', 'name' => 'QRIS', 'admin_fee' => 1000],
                ],
            ], 200),
        ]);

        $client = app(PaycraftClient::class);
        $methods = $client->getPaymentMethods();

        $this->assertArrayHasKey('data', $methods);
        $this->assertCount(2, $methods['data']);

        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://paysandbox.craftivelabs.com/api/v1/payment-methods'
                && $request->hasHeader('Authorization', 'Bearer secret-sandbox-api-key-123');
        });
    }

    public function test_create_va_and_qris_payments_do_not_retry_automatically_on_failure(): void
    {
        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va' => Http::response(['message' => 'Server Error'], 500),
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris' => Http::response(['message' => 'Gateway Timeout'], 504),
        ]);

        $client = app(PaycraftClient::class);

        try {
            $client->createVaPayment([
                'bank_code' => 'BRI',
                'ref_client' => 'PRG-VA-1',
                'amount' => 50000,
            ]);
            $this->fail('Seharusnya melempar PaycraftException.');
        } catch (PaycraftException $exception) {
            $this->assertSame(500, $exception->statusCode);
            $this->assertStringNotContainsString('secret-sandbox-api-key-123', $exception->getMessage());
        }

        try {
            $client->createQrisPayment([
                'ref_client' => 'PRG-QRIS-1',
                'amount' => 50000,
            ]);
            $this->fail('Seharusnya melempar PaycraftException.');
        } catch (PaycraftException $exception) {
            $this->assertSame(504, $exception->statusCode);
            $this->assertStringNotContainsString('secret-sandbox-api-key-123', $exception->getMessage());
        }

        Http::assertSentCount(2);
    }

    public function test_sanitize_for_storage_redacts_api_key_and_sensitive_fields(): void
    {
        $client = app(PaycraftClient::class);

        $sanitized = $client->sanitizeForStorage([
            'ref' => 'VA-123',
            'api_key' => 'secret-sandbox-api-key-123',
            'nested' => [
                'authorization' => 'Bearer secret-sandbox-api-key-123',
                'note' => 'debug secret-sandbox-api-key-123',
            ],
        ]);

        $this->assertSame('VA-123', $sanitized['ref']);
        $this->assertSame('[REDACTED]', $sanitized['api_key']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['authorization']);
        $this->assertStringNotContainsString('secret-sandbox-api-key-123', $sanitized['nested']['note']);
    }

    public function test_get_qris_and_va_payment_normalize_response(): void
    {
        Http::fake([
            'https://paysandbox.craftivelabs.com/api/v1/payments/va/VA-001' => Http::response([
                'data' => [
                    'ref' => 'VA-001',
                    'ref_client' => 'PRG-1',
                    'status' => 'paid',
                    'amount' => 50000,
                    'admin_fee' => 4000,
                    'grand_total' => 54000,
                    'va_number' => '888800001234',
                ],
            ], 200),
            'https://paysandbox.craftivelabs.com/api/v1/payments/qris/QRS-001' => Http::response([
                'ref' => 'QRS-001',
                'ref_client' => 'PRG-2',
                'status' => 'completed',
                'amount' => 50000,
                'admin_fee' => 1000,
                'grand_total' => 51000,
                'qris_data' => '000201010212...',
                'checkout_url' => 'https://paysandbox.craftivelabs.com/checkout/QRS-001',
            ], 200),
        ]);

        $client = app(PaycraftClient::class);

        $va = $client->getVaPayment('VA-001');
        $this->assertSame('VA-001', $va['ref']);
        $this->assertSame('paid', $va['status']);
        $this->assertSame(54000, $va['grand_total']);

        $qris = $client->getQrisPayment('QRS-001');
        $this->assertSame('QRS-001', $qris['ref']);
        $this->assertSame('completed', $qris['status']);
        $this->assertSame(51000, $qris['grand_total']);
    }

    public function test_webhook_verifier_validates_hmac_signature_and_fails_safe_without_header_config(): void
    {
        $verifier = app(PaycraftWebhookVerifier::class);

        $unsigned = '{"ref_client":"PRG-1","ref_system":"QRS-1","status":"paid","amount":100000,"signature":""}';
        $sig = hash_hmac('sha256', $unsigned, 'secret-webhook-key-456');
        $signedBody = str_replace('"signature":""', '"signature":"'.$sig.'"', $unsigned);

        $this->assertTrue($verifier->verify($signedBody, $sig));
        $this->assertFalse($verifier->verify($signedBody, 'salah'));
        $this->assertFalse($verifier->verify(str_replace('100000', '999999', $signedBody), $sig));

        config(['paycraft.webhook_signature_header' => null]);
        $this->assertFalse($verifier->verify($signedBody, $sig));
    }
}
