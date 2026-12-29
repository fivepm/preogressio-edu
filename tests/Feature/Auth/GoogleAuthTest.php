<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureSingleDevice;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;
use Tests\TestCase;

class GoogleAuthTest extends TestCase
{
    use RefreshDatabase;

    private function mockGoogleUser(array $attributes): void
    {
        $socialiteUser = new SocialiteUser;
        $socialiteUser->map([
            'id' => $attributes['id'] ?? 'google-uid-123',
            'name' => $attributes['name'] ?? 'Peserta Google',
            'email' => $attributes['email'] ?? 'peserta.google@example.com',
        ]);
        $socialiteUser->setRaw([
            'email_verified' => $attributes['email_verified'] ?? true,
        ]);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andReturn($socialiteUser);

        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);
    }

    private function fakeTurnstileSuccess(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);
    }

    public function test_google_services_config_and_env_example_are_present(): void
    {
        $this->assertArrayHasKey('google', config('services'));
        $this->assertArrayHasKey('client_id', config('services.google'));
        $this->assertArrayHasKey('client_secret', config('services.google'));
        $this->assertArrayHasKey('redirect', config('services.google'));

        $envExample = file_get_contents(base_path('.env.example'));
        $this->assertNotFalse($envExample);
        $this->assertStringContainsString('GOOGLE_CLIENT_ID=', $envExample);
        $this->assertStringContainsString('GOOGLE_CLIENT_SECRET=', $envExample);
        $this->assertStringContainsString('GOOGLE_REDIRECT_URI=', $envExample);
    }

    public function test_new_google_user_is_created_without_otp_and_must_complete_profile(): void
    {
        Mail::fake();

        $this->mockGoogleUser([
            'id' => 'google-new-001',
            'name' => 'Ayu Lestari',
            'email' => 'ayu@example.com',
            'email_verified' => true,
        ]);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('profile.complete.show'));
        Mail::assertNothingQueued();

        $user = User::query()->where('email', 'ayu@example.com')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-new-001', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertNotNull($user->active_session_token);
        $this->assertFalse($user->hasCompletedProfile());

        // Cannot open dashboard before completing profile
        $this->get(route('dashboard'))->assertRedirect(route('profile.complete.show'));

        // Complete profile
        $complete = $this->post(route('profile.complete.store'), [
            'phone' => '0812-9988-7766',
            'gender' => 'P',
            'birth_date' => '2005-08-17',
        ]);

        $complete->assertRedirect(route('dashboard'));
        $user->refresh();
        $this->assertSame('6281299887766', $user->phone);
        $this->assertSame('P', $user->gender);
        $this->assertSame('2005-08-17', $user->birth_date->format('Y-m-d'));
        $this->assertTrue($user->hasCompletedProfile());

        $this->get(route('dashboard'))->assertOk()->assertSee('Ayu Lestari');
    }

    public function test_existing_verified_account_is_linked_to_google(): void
    {
        $user = User::factory()->create([
            'email' => 'terverifikasi@example.com',
            'password' => 'PasswordLama1',
            'google_id' => null,
        ]);
        $originalPasswordHash = $user->password;

        $this->mockGoogleUser([
            'id' => 'google-link-002',
            'name' => 'Nama Baru',
            'email' => 'terverifikasi@example.com',
            'email_verified' => true,
        ]);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame('google-link-002', $user->google_id);
        $this->assertSame($originalPasswordHash, $user->password);
    }

    public function test_existing_unverified_account_drops_old_password_links_google_and_verifies(): void
    {
        $user = User::factory()->unverified()->create([
            'email' => 'belumverif@example.com',
            'password' => 'PasswordLama1',
            'google_id' => null,
        ]);

        EmailOtp::factory()->for($user)->create([
            'purpose' => EmailOtp::PURPOSE_VERIFY,
        ]);

        $this->mockGoogleUser([
            'id' => 'google-unverif-003',
            'name' => 'Peserta Unverif',
            'email' => 'belumverif@example.com',
            'email_verified' => true,
        ]);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertSame('google-unverif-003', $user->google_id);
        $this->assertNull($user->password);
        $this->assertNotNull($user->email_verified_at);
        $this->assertDatabaseMissing('email_otps', [
            'user_id' => $user->id,
            'purpose' => EmailOtp::PURPOSE_VERIFY,
        ]);
    }

    public function test_google_login_rejects_unverified_google_email(): void
    {
        $this->mockGoogleUser([
            'id' => 'google-bad-004',
            'email' => 'unverified@example.com',
            'email_verified' => false,
        ]);

        $response = $this->get(route('auth.google.callback'));

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('error');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.com']);
    }

    public function test_google_login_handles_cancel_and_state_error_gracefully(): void
    {
        $cancelled = $this->get(route('auth.google.callback', ['error' => 'access_denied']));
        $cancelled->assertRedirect(route('login'));
        $cancelled->assertSessionHas('error');
        $this->assertGuest();

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('user')->once()->andThrow(new InvalidStateException);
        Socialite::shouldReceive('driver')->with('google')->once()->andReturn($provider);

        $stateError = $this->get(route('auth.google.callback'));
        $stateError->assertRedirect(route('login'));
        $stateError->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_google_login_enforces_single_device_rule(): void
    {
        $user = User::factory()->create([
            'email' => 'single@example.com',
            'google_id' => 'google-single-005',
            'active_session_token' => str_repeat('a', 60),
        ]);
        $oldToken = $user->active_session_token;

        $this->mockGoogleUser([
            'id' => 'google-single-005',
            'email' => 'single@example.com',
            'email_verified' => true,
        ]);

        $this->get(route('auth.google.callback'))->assertRedirect(route('dashboard'));

        $newToken = $user->fresh()->active_session_token;
        $this->assertNotSame($oldToken, $newToken);

        // Old device session must be rejected
        $this->actingAs($user->fresh())
            ->withSession(['device_token' => $oldToken])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', EnsureSingleDevice::REJECTED_MESSAGE);
    }

    public function test_passwordless_google_account_does_not_crash_email_login_and_can_set_password_via_forgot_password(): void
    {
        $this->fakeTurnstileSuccess();

        $user = User::factory()->create([
            'email' => 'nopass@example.com',
            'google_id' => 'google-nopass-006',
            'password' => null,
        ]);

        // Email login must not throw TypeError/500
        $loginResponse = $this->post(route('login'), [
            'email' => 'nopass@example.com',
            'password' => 'CobaMasuk1',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $loginResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Can create password via Lupa Password OTP
        EmailOtp::factory()->for($user)->reset()->create([
            'code_hash' => Hash::make('987654'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->withSession(['otp_reset_email' => $user->email])
            ->post(route('password.reset.update'), [
                'code' => '987654',
                'password' => 'PasswordBaru1',
                'password_confirmation' => 'PasswordBaru1',
            ])
            ->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('PasswordBaru1', $user->fresh()->password));
    }

    public function test_google_login_button_only_appears_for_peserta_not_admin_or_operator(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk dengan Google');
        $this->get(route('register'))->assertOk()->assertSee('Masuk dengan Google');

        $this->get(route('admin.login'))->assertOk()->assertDontSee('Masuk dengan Google');
        $this->get(route('operator.login'))->assertOk()->assertDontSee('Masuk dengan Google');
    }
}
