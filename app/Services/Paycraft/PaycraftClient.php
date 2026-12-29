<?php

namespace App\Services\Paycraft;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaycraftClient
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'api_key',
        'apikey',
        'authorization',
        'secret',
        'webhook_secret',
        'token',
        'access_token',
        'bearer',
    ];

    /**
     * @return array<int|string, mixed>
     */
    public function getPaymentMethods(): array
    {
        $response = $this->send('GET', '/api/v1/payment-methods');

        return $this->extractPayload($response);
    }

    /**
     * Jangan ulangi otomatis request pembuatan pembayaran agar tidak membuat tagihan ganda.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createVaPayment(array $payload): array
    {
        $response = $this->send('POST', '/api/v1/payments/va', $payload);

        return $this->normalizePaymentResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function getVaPayment(string $ref): array
    {
        $template = (string) config('paycraft.va_status_endpoint', '/api/v1/payments/va/{ref}');
        $endpoint = str_replace('{ref}', rawurlencode($ref), $template);
        $response = $this->send('GET', $endpoint);

        return $this->normalizePaymentResponse($response);
    }

    /**
     * Jangan ulangi otomatis request pembuatan pembayaran agar tidak membuat tagihan ganda.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function createQrisPayment(array $payload): array
    {
        $response = $this->send('POST', '/api/v1/payments/qris', $payload);

        return $this->normalizePaymentResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function getQrisPayment(string $ref): array
    {
        $template = trim((string) config('paycraft.qris_status_endpoint', ''));
        if ($template === '') {
            throw new PaycraftException('Endpoint cek status QRIS Paycraft belum dikonfigurasi.');
        }

        $endpoint = str_replace('{ref}', rawurlencode($ref), $template);
        $response = $this->send('GET', $endpoint);

        return $this->normalizePaymentResponse($response);
    }

    public function hasQrisStatusEndpoint(): bool
    {
        return trim((string) config('paycraft.qris_status_endpoint', '')) !== '';
    }

    /**
     * Autentikasi Paycraft dipusatkan di satu method agar mudah diubah jika format berubah.
     */
    protected function authenticatedRequest(): PendingRequest
    {
        $apiKey = trim((string) config('paycraft.api_key', ''));
        if ($apiKey === '') {
            throw new PaycraftException('Konfigurasi API key Paycraft belum diisi.');
        }

        return Http::baseUrl((string) config('paycraft.base_url'))
            ->acceptJson()
            ->asJson()
            ->withToken($apiKey)
            ->connectTimeout((int) config('paycraft.connect_timeout', 5))
            ->timeout((int) config('paycraft.timeout', 15));
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $method, string $endpoint, array $payload = []): Response
    {
        $request = $this->authenticatedRequest();

        try {
            $response = match (strtoupper($method)) {
                'POST' => $request->post($endpoint, $payload),
                'PUT' => $request->put($endpoint, $payload),
                default => $request->get($endpoint, $payload),
            };
        } catch (ConnectionException $exception) {
            Log::warning('Koneksi ke Paycraft gagal.', [
                'method' => $method,
                'endpoint' => $endpoint,
            ]);

            throw new PaycraftException(
                'Tidak dapat terhubung ke layanan pembayaran Paycraft.',
                null,
                $exception,
            );
        }

        if ($response->failed()) {
            $body = $response->json();
            $sanitizedBody = is_array($body) ? $this->sanitizeForStorage($body) : null;

            Log::warning('Permintaan Paycraft mengembalikan status gagal.', [
                'method' => $method,
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'provider_message' => is_array($sanitizedBody) ? ($sanitizedBody['message'] ?? null) : null,
                'provider_errors' => is_array($sanitizedBody) ? ($sanitizedBody['error'] ?? $sanitizedBody['errors'] ?? null) : null,
            ]);

            throw new PaycraftException(
                'Layanan pembayaran Paycraft mengembalikan respons gagal.',
                $response->status(),
            );
        }

        return $response;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function extractPayload(Response $response): array
    {
        $decoded = $response->json();
        if (! is_array($decoded)) {
            throw new PaycraftException('Respons Paycraft tidak berbentuk JSON yang valid.', $response->status());
        }

        return $this->sanitizeForStorage($decoded);
    }

    /**
     * Normalisasi respons Paycraft di satu tempat karena amplop JSON (root vs data.*) bisa berbeda.
     *
     * @return array<string, mixed>
     */
    private function normalizePaymentResponse(Response $response): array
    {
        $raw = $this->extractPayload($response);
        $data = (isset($raw['data']) && is_array($raw['data'])) ? $raw['data'] : $raw;

        return [
            'ref' => $this->firstNonEmptyString($data, ['ref', 'ref_system', 'reference']),
            'ref_client' => $this->firstNonEmptyString($data, ['ref_client', 'client_ref']),
            'status' => $this->firstNonEmptyString($data, ['status']),
            'amount' => $this->firstNullableInt($data, ['amount']),
            'admin_fee' => $this->firstNullableInt($data, ['admin_fee', 'fee']),
            'grand_total' => $this->firstNullableInt($data, ['grand_total', 'total_amount']),
            'total_received' => $this->firstNullableInt($data, ['total_received']),
            'va_number' => $this->firstNonEmptyString($data, ['va_number', 'virtual_account']),
            'expired_at' => $this->firstNonEmptyString($data, ['expired_at', 'expires_at']),
            'qris_data' => $this->firstNonEmptyString($data, ['qris_data', 'qr_string', 'qr_data']),
            'checkout_url' => $this->firstNonEmptyString($data, ['checkout_url', 'payment_url']),
            'raw' => $raw,
        ];
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    public function sanitizeForStorage(array $data): array
    {
        $apiKey = (string) config('paycraft.api_key', '');
        $secret = (string) config('paycraft.webhook_secret', '');

        $sanitized = [];
        foreach ($data as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            if (in_array($normalizedKey, self::SENSITIVE_KEYS, true)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->sanitizeForStorage($value);

                continue;
            }

            if (is_string($value)) {
                if ($apiKey !== '' && str_contains($value, $apiKey)) {
                    $value = str_replace($apiKey, '[REDACTED]', $value);
                }
                if ($secret !== '' && str_contains($value, $secret)) {
                    $value = str_replace($secret, '[REDACTED]', $value);
                }
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     */
    private function firstNonEmptyString(array $data, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
            if (is_int($value) || is_float($value)) {
                return (string) $value;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $keys
     */
    private function firstNullableInt(array $data, array $keys): ?int
    {
        foreach ($keys as $key) {
            $value = $data[$key] ?? null;
            if (is_int($value)) {
                return $value;
            }
            if (is_numeric($value)) {
                return (int) round((float) $value);
            }
        }

        return null;
    }
}
