<?php

namespace Tests\Feature\Auth;

use App\Http\Middleware\EnsureSingleDevice;
use App\Models\EmailOtp;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SingleDeviceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth', 'single.device'])->get('/_test/single-device', function () {
            return response()->json(['ok' => true]);
        });
    }

    private function fakeTurnstileSuccess(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);
    }

    public function test_login_sets_active_session_token_and_allows_current_device(): void
    {
        $this->fakeTurnstileSuccess();

        $user = User::factory()->create([
            'email' => 'device@example.com',
            'password' => 'Rahasia123',
        ]);

        $this->post(route('login'), [
            'email' => 'device@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertRedirect('/dashboard');

        $user->refresh();
        $this->assertNotNull($user->active_session_token);
        $this->assertSame(60, strlen($user->active_session_token));
        $this->assertSame($user->active_session_token, session('device_token'));

        $this->get('/_test/single-device')
            ->assertOk()
            ->assertJson(['ok' => true]);
    }

    public function test_old_session_is_rejected_after_new_device_logs_in(): void
    {
        $this->fakeTurnstileSuccess();

        $user = User::factory()->create([
            'email' => 'dua@example.com',
            'password' => 'Rahasia123',
        ]);

        // Device A logs in
        $this->post(route('login'), [
            'email' => 'dua@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $deviceAToken = $user->fresh()->active_session_token;

        // Device B logs in (fresh session)
        $this->flushSession();
        $this->app['auth']->forgetGuards();

        $this->post(route('login'), [
            'email' => 'dua@example.com',
            'password' => 'Rahasia123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $deviceBToken = $user->fresh()->active_session_token;
        $this->assertNotSame($deviceAToken, $deviceBToken);

        // Device A makes a web request with its old token
        $response = $this->actingAs($user->fresh())
            ->withSession(['device_token' => $deviceAToken])
            ->get('/_test/single-device');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status', EnsureSingleDevice::REJECTED_MESSAGE);
        $this->assertGuest();

        // Device A makes an AJAX request with its old token -> 401 JSON
        $ajaxResponse = $this->actingAs($user->fresh())
            ->withSession(['device_token' => $deviceAToken])
            ->getJson('/_test/single-device');

        $ajaxResponse->assertUnauthorized();
        $ajaxResponse->assertJson([
            'message' => EnsureSingleDevice::REJECTED_MESSAGE,
        ]);
        $this->assertGuest();

        // Device B continues to work
        $deviceBResponse = $this->actingAs($user->fresh())
            ->withSession(['device_token' => $deviceBToken])
            ->get('/_test/single-device');

        $deviceBResponse->assertOk();
    }

    public function test_password_reset_rotates_active_session_token(): void
    {
        $user = User::factory()->create([
            'email' => 'rotate@example.com',
            'password' => 'Lama1234',
            'active_session_token' => str_repeat('a', 60),
        ]);

        EmailOtp::factory()->for($user)->reset()->create([
            'code_hash' => Hash::make('135790'),
            'expires_at' => now()->addMinutes(5),
        ]);

        $this->withSession(['otp_reset_email' => $user->email])
            ->post(route('password.reset.update'), [
                'code' => '135790',
                'password' => 'Baru1234',
                'password_confirmation' => 'Baru1234',
            ])
            ->assertRedirect(route('login'));

        $this->assertNotSame(str_repeat('a', 60), $user->fresh()->active_session_token);
    }
}
