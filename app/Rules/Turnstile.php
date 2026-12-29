<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Throwable;

class Turnstile implements ValidationRule
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private readonly ?string $remoteIp = null,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $secret = (string) config('progressio.turnstile.secret_key', '');

        if (! is_string($value) || trim($value) === '' || $secret === '') {
            $fail('Verifikasi keamanan gagal. Silakan coba lagi.');

            return;
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->post(self::VERIFY_URL, [
                    'secret' => $secret,
                    'response' => $value,
                    'remoteip' => $this->remoteIp ?? request()->ip(),
                ]);
        } catch (Throwable) {
            $fail('Verifikasi keamanan tidak dapat dihubungi. Silakan coba lagi.');

            return;
        }

        if (! $response->successful() || $response->json('success') !== true) {
            $fail('Verifikasi keamanan gagal. Silakan muat ulang dan coba lagi.');
        }
    }
}
