<?php

namespace App\Mail;

use App\Models\EmailOtp;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly User $user,
        public readonly string $code,
        public readonly string $purpose,
        public readonly int $expiresMinutes = 5,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->purpose === EmailOtp::PURPOSE_RESET
            ? 'Kode OTP Reset Password Progressio Edu'
            : 'Kode OTP Verifikasi Email Progressio Edu';

        return new Envelope(
            subject: $subject,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp',
        );
    }
}
