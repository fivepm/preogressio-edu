<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegisterAndOtpTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTurnstileSuccess(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);
    }

    public function test_register_page_renders(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
        $response->assertSee('Buat Akun Peserta');
        $response->assertSee('cf-turnstile');
    }

    public function test_user_can_register_with_normalized_phone_and_is_not_logged_in_before_otp(): void
    {
        $this->fakeTurnstileSuccess();
        Mail::fake();

        $response = $this->post(route('register'), [
            'name' => 'Raka Pratama',
            'email' => 'raka@example.com',
            'phone' => '0812-3456-7890',
            'gender' => 'L',
            'birth_date' => '2006-05-10',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertRedirect(route('verification.otp.show'));
        $this->assertGuest();

        $user = User::query()->where('email', 'raka@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame('6281234567890', $user->phone);
        $this->assertNull($user->email_verified_at);

        Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email)
                && $mail->purpose === EmailOtp::PURPOSE_VERIFY
                && preg_match('/^\d{6}$/', $mail->code) === 1;
        });
    }

    public function test_register_normalizes_plus62_and_rejects_duplicate_phone_and_weak_password(): void
    {
        $this->fakeTurnstileSuccess();
        Mail::fake();

        User::factory()->create(['phone' => '6281234567890']);

        $response = $this->post(route('register'), [
            'name' => 'Bima',
            'email' => 'bima@example.com',
            'phone' => '+62 812 3456 7890',
            'gender' => 'L',
            'birth_date' => '2005-01-15',
            'password' => 'hanyaHuruf',
            'password_confirmation' => 'hanyaHuruf',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertSessionHasErrors(['phone', 'password']);
        $this->assertDatabaseMissing('users', ['email' => 'bima@example.com']);
    }

    public function test_otp_verification_succeeds_and_deletes_otp(): void
    {
        $user = User::factory()->unverified()->create();
        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
            'code_hash' => Hash::make('654321'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
        ]);

        $response = $this->withSession(['otp_verify_user_id' => $user->id])
            ->post(route('verification.otp.verify'), [
                'code' => '654321',
            ]);

        $response->assertRedirect('/login');
        $this->assertGuest();

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseMissing('email_otps', [
            'user_id' => $user->id,
            'purpose' => EmailOtp::PURPOSE_VERIFY,
        ]);
    }

    public function test_otp_verification_fails_on_wrong_code_and_blocks_after_five_attempts(): void
    {
        $user = User::factory()->unverified()->create();
        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
            'code_hash' => Hash::make('111222'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'last_sent_at' => now(),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $res = $this->withSession(['otp_verify_user_id' => $user->id])
                ->post(route('verification.otp.verify'), ['code' => '999999']);

            $res->assertSessionHasErrors('code');
        }

        $otp = EmailOtp::query()->where('user_id', $user->id)->first();
        $this->assertSame(5, $otp->attempts);

        // Even the real code must now be rejected because attempts limit was reached
        $sixth = $this->withSession(['otp_verify_user_id' => $user->id])
            ->post(route('verification.otp.verify'), ['code' => '111222']);

        $sixth->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_otp_verification_fails_when_expired(): void
    {
        $user = User::factory()->unverified()->create();
        EmailOtp::factory()->for($user)->expired()->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
            'code_hash' => Hash::make('123456'),
        ]);

        $response = $this->withSession(['otp_verify_user_id' => $user->id])
            ->post(route('verification.otp.verify'), ['code' => '123456']);

        $response->assertSessionHasErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);
    }

    public function test_otp_resend_enforces_60_second_cooldown(): void
    {
        Mail::fake();

        $user = User::factory()->unverified()->create();
        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
            'last_sent_at' => now()->subSeconds(20),
        ]);

        $tooSoon = $this->withSession(['otp_verify_user_id' => $user->id])
            ->post(route('verification.otp.resend'));

        $tooSoon->assertSessionHas('error');
        Mail::assertNothingQueued();

        $this->travel(45)->seconds();

        $allowed = $this->withSession(['otp_verify_user_id' => $user->id])
            ->post(route('verification.otp.resend'));

        $allowed->assertSessionHas('status');
        Mail::assertQueued(OtpMail::class, 1);
    }
}
