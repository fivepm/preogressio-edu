<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public const EXPIRES_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    public const STATUS_VALID = 'valid';

    public const STATUS_INVALID = 'invalid';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_TOO_MANY_ATTEMPTS = 'too_many_attempts';

    public const STATUS_MISSING = 'missing';

    /**
     * @return array{sent: bool, retry_after: int}
     */
    public function send(User $user, string $purpose): array
    {
        $existing = EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->first();

        $now = now();

        if ($existing && $existing->last_sent_at) {
            $elapsed = (int) $existing->last_sent_at->diffInSeconds($now, false);
            if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                return [
                    'sent' => false,
                    'retry_after' => max(1, self::RESEND_COOLDOWN_SECONDS - $elapsed),
                ];
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        EmailOtp::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'purpose' => $purpose,
            ],
            [
                'code_hash' => Hash::make($code),
                'expires_at' => $now->copy()->addMinutes(self::EXPIRES_MINUTES),
                'attempts' => 0,
                'last_sent_at' => $now,
            ]
        );

        Mail::to($user->email)->queue(new OtpMail($user, $code, $purpose, self::EXPIRES_MINUTES));

        return [
            'sent' => true,
            'retry_after' => 0,
        ];
    }

    public function verify(User $user, string $purpose, string $code): string
    {
        $otp = EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->first();

        if (! $otp) {
            return self::STATUS_MISSING;
        }

        if ($otp->expires_at->isPast()) {
            return self::STATUS_EXPIRED;
        }

        if ($otp->attempts >= self::MAX_ATTEMPTS) {
            return self::STATUS_TOO_MANY_ATTEMPTS;
        }

        if (! Hash::check(trim($code), $otp->code_hash)) {
            $otp->increment('attempts');
            $otp->refresh();

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                return self::STATUS_TOO_MANY_ATTEMPTS;
            }

            return self::STATUS_INVALID;
        }

        $otp->delete();

        return self::STATUS_VALID;
    }

    public function remainingResendCooldown(User $user, string $purpose): int
    {
        $otp = EmailOtp::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->first();

        if (! $otp || ! $otp->last_sent_at) {
            return 0;
        }

        $elapsed = (int) $otp->last_sent_at->diffInSeconds(now(), false);

        return max(0, self::RESEND_COOLDOWN_SECONDS - $elapsed);
    }
}
