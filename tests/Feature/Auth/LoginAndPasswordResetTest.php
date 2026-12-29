<?php

namespace Tests\Feature\Auth;

use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginAndPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTurnstileSuccess(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);
    }

    public function test_login_page_renders_without_remember_me(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('Selamat Datang Kembali');
        $response->assertSee('Progress Today, Success Tomorrow');
        $response->assertSee('Masuk dengan Google');
        $response->assertSee('data-password-toggle', false);
        $response->assertDontSee('name="remember"', false);
    }

    public function test_verified_user_can_login_and_logout_with_session_regeneration(): void
    {
        $this->fakeTurnstileSuccess();

        $user = User::factory()->create([
            'email' => 'peserta@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->get(route('login'));
        $oldSessionId = session()->getId();

        $response = $this->post(route('login'), [
            'email' => 'peserta@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($oldSessionId, session()->getId());

        $loggedInSessionId = session()->getId();

        $logout = $this->post(route('logout'));
        $logout->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNotSame($loggedInSessionId, session()->getId());
    }

    public function test_unverified_user_with_correct_password_receives_otp_and_is_redirected(): void
    {
        $this->fakeTurnstileSuccess();
        Mail::fake();

        $user = User::factory()->unverified()->create([
            'email' => 'belum@example.com',
            'password' => 'Rahasia123',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'belum@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertRedirect(route('verification.otp.show'));
        $this->assertGuest();

        Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use ($user) {
            return $mail->hasTo($user->email) && $mail->purpose === EmailOtp::PURPOSE_VERIFY;
        });
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $this->fakeTurnstileSuccess();

        User::factory()->create([
            'email' => 'limit@example.com',
            'password' => 'Rahasia123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $res = $this->post(route('login'), [
                'email' => 'limit@example.com',
                'password' => 'SalahPassword1',
                'cf-turnstile-response' => 'valid-token',
            ]);

            $res->assertSessionHasErrors('email');
        }

        // 6th attempt even with right password should be throttled
        $blocked = $this->post(route('login'), [
            'email' => 'limit@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $blocked->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_forgot_password_returns_same_response_whether_email_exists_or_not(): void
    {
        $this->fakeTurnstileSuccess();
        Mail::fake();

        User::factory()->create(['email' => 'ada@example.com']);

        $existingResponse = $this->post(route('password.email'), [
            'email' => 'ada@example.com',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $existingResponse->assertRedirect(route('password.reset.form'));
        $existingResponse->assertSessionHas('status', ForgotPasswordController::GENERIC_SENT_MESSAGE);
        Mail::assertQueued(OtpMail::class, 1);

        $missingResponse = $this->post(route('password.email'), [
            'email' => 'tidakada@example.com',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $missingResponse->assertRedirect(route('password.reset.form'));
        $missingResponse->assertSessionHas('status', ForgotPasswordController::GENERIC_SENT_MESSAGE);
        Mail::assertQueued(OtpMail::class, 1);
    }

    public function test_user_can_reset_password_with_valid_reset_otp(): void
    {
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'Lama1234',
        ]);

        EmailOtp::factory()->for($user)->reset()->create([
            'code_hash' => Hash::make('246810'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->withSession(['otp_reset_email' => $user->email])
            ->post(route('password.reset.update'), [
                'code' => '246810',
                'password' => 'Baru1234',
                'password_confirmation' => 'Baru1234',
            ]);

        $response->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Baru1234', $user->fresh()->password));
        $this->assertDatabaseMissing('email_otps', [
            'user_id' => $user->id,
            'purpose' => EmailOtp::PURPOSE_RESET,
        ]);
    }
}
