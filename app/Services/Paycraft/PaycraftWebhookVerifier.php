<?php

namespace App\Services\Paycraft;

use Illuminate\Http\Request;

class PaycraftWebhookVerifier
{
    public function configuredHeaderName(): ?string
    {
        $header = trim((string) config('paycraft.webhook_signature_header', ''));

        return $header !== '' ? $header : null;
    }

    public function extractSignatureHeader(Request $request): ?string
    {
        $headerName = $this->configuredHeaderName();
        if ($headerName === null) {
            return null;
        }

        $value = $request->header($headerName);
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }

    /**
     * Verifikasi tanda tangan webhook sesuai algoritma Paycraft.
     * Gagal aman jika secret atau nama header belum dikonfigurasi.
     */
    public function verify(string $rawBody, ?string $headerSignature): bool
    {
        $secret = trim((string) config('paycraft.webhook_secret', ''));
        if ($secret === '' || $this->configuredHeaderName() === null) {
            return false;
        }

        if ($headerSignature === null || $headerSignature === '') {
            return false;
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return false;
        }

        $bodySignature = $payload['signature'] ?? null;
        if (! is_string($bodySignature) || $bodySignature === '') {
            return false;
        }

        if (! hash_equals($bodySignature, $headerSignature)) {
            return false;
        }

        $unsignedBody = str_replace(
            '"signature":"'.$bodySignature.'"',
            '"signature":""',
            $rawBody,
        );

        if ($unsignedBody === $rawBody) {
            $unsignedBody = (string) preg_replace(
                '/"signature"\s*:\s*"'.preg_quote($bodySignature, '/').'"/',
                '"signature":""',
                $rawBody,
                1,
            );
        }

        $expectedSignature = hash_hmac('sha256', $unsignedBody, $secret);

        return hash_equals($expectedSignature, $headerSignature);
    }

    /**
     * @return array{ref: ?string, ref_client: ?string, status: ?string, amount: ?int, grand_total: ?int, type: ?string}
     */
    public function parsePayload(string $rawBody): array
    {
        $decoded = json_decode($rawBody, true);
        if (! is_array($decoded)) {
            return [
                'ref' => null,
                'ref_client' => null,
                'status' => null,
                'amount' => null,
                'grand_total' => null,
                'type' => null,
            ];
        }

        $ref = $decoded['ref_system'] ?? $decoded['ref'] ?? null;
        $refClient = $decoded['ref_client'] ?? null;
        $status = $decoded['status'] ?? null;
        $amount = $decoded['amount'] ?? null;
        $grandTotal = $decoded['grand_total'] ?? null;
        $type = $decoded['type'] ?? null;

        return [
            'ref' => is_string($ref) && trim($ref) !== '' ? trim($ref) : null,
            'ref_client' => is_string($refClient) && trim($refClient) !== '' ? trim($refClient) : null,
            'status' => is_string($status) && trim($status) !== '' ? strtolower(trim($status)) : null,
            'amount' => is_numeric($amount) ? (int) round((float) $amount) : null,
            'grand_total' => is_numeric($grandTotal) ? (int) round((float) $grandTotal) : null,
            'type' => is_string($type) && trim($type) !== '' ? strtolower(trim($type)) : null,
        ];
    }
}
