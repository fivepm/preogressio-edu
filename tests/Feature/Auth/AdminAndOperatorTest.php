<?php

namespace Tests\Feature\Auth;

use App\Models\Operator;
use App\Models\User;
use App\Rules\Turnstile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminAndOperatorTest extends TestCase
{
    use RefreshDatabase;

    private function fakeTurnstileSuccess(): void
    {
        config()->set('progressio.turnstile.secret_key', 'test-secret');

        Http::fake([
            Turnstile::VERIFY_URL => Http::response(['success' => true], 200),
        ]);
    }

    public function test_admin_login_is_always_rejected_when_username_or_hash_is_empty(): void
    {
        $this->fakeTurnstileSuccess();

        config()->set('progressio.admin.username', '');
        config()->set('progressio.admin.password_hash', '');

        $response = $this->post(route('admin.login.store'), [
            'username' => 'admin',
            'password' => 'Password123',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertNull(session('admin_authenticated'));
    }

    public function test_admin_can_login_manage_operators_and_logout(): void
    {
        $this->fakeTurnstileSuccess();

        config()->set('progressio.admin.username', 'superadmin');
        config()->set('progressio.admin.password_hash', Hash::make('AdminRahasia1'));

        $login = $this->post(route('admin.login.store'), [
            'username' => 'superadmin',
            'password' => 'AdminRahasia1',
            'cf-turnstile-response' => 'valid-token',
        ]);

        $login->assertRedirect(route('admin.operators.index'));
        $this->assertTrue(session('admin_authenticated'));

        // Create operator
        $create = $this->post(route('admin.operators.store'), [
            'name' => 'Operator TWK',
            'username' => 'op_twk',
            'password' => 'Operator123',
            'password_confirmation' => 'Operator123',
        ]);

        $create->assertRedirect(route('admin.operators.index'));
        $operator = Operator::query()->where('username', 'op_twk')->firstOrFail();
        $this->assertTrue($operator->is_active);

        // Toggle inactive
        $this->patch(route('admin.operators.toggle', $operator))
            ->assertRedirect(route('admin.operators.index'));
        $this->assertFalse($operator->fresh()->is_active);

        // Reset password
        $this->patch(route('admin.operators.reset-password', $operator), [
            'new_password' => 'OperatorBaru9',
            'new_password_confirmation' => 'OperatorBaru9',
        ])->assertRedirect(route('admin.operators.index'));

        $this->assertTrue(Hash::check('OperatorBaru9', $operator->fresh()->password));

        // Logout admin
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertNull(session('admin_authenticated'));
    }

    public function test_admin_login_is_rate_limited_after_five_failures(): void
    {
        $this->fakeTurnstileSuccess();

        config()->set('progressio.admin.username', 'superadmin');
        config()->set('progressio.admin.password_hash', Hash::make('AdminRahasia1'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), [
                'username' => 'superadmin',
                'password' => 'Salah123',
                'cf-turnstile-response' => 'valid-token',
            ])->assertSessionHasErrors('username');
        }

        // 6th attempt even with correct password is blocked
        $this->post(route('admin.login.store'), [
            'username' => 'superadmin',
            'password' => 'AdminRahasia1',
            'cf-turnstile-response' => 'valid-token',
        ])->assertSessionHasErrors('username');

        $this->assertNull(session('admin_authenticated'));
    }

    public function test_operator_can_login_when_active_and_is_kicked_when_deactivated(): void
    {
        $this->fakeTurnstileSuccess();

        $operator = Operator::factory()->create([
            'username' => 'op_tiu',
            'password' => 'Operator123',
            'is_active' => true,
        ]);

        $this->post(route('operator.login.store'), [
            'username' => 'op_tiu',
            'password' => 'Operator123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertRedirect(route('operator.dashboard'));

        $this->assertAuthenticatedAs($operator, 'operator');

        $this->get(route('operator.dashboard'))->assertOk()->assertSee($operator->name);

        // Deactivate while logged in
        $operator->forceFill(['is_active' => false])->save();

        $this->get(route('operator.dashboard'))
            ->assertRedirect(route('operator.login'))
            ->assertSessionHas('error');

        $this->assertGuest('operator');
    }

    public function test_inactive_operator_cannot_login(): void
    {
        $this->fakeTurnstileSuccess();

        Operator::factory()->inactive()->create([
            'username' => 'op_off',
            'password' => 'Operator123',
        ]);

        $this->post(route('operator.login.store'), [
            'username' => 'op_off',
            'password' => 'Operator123',
            'cf-turnstile-response' => 'valid-token',
        ])->assertSessionHasErrors('username');

        $this->assertGuest('operator');
    }

    public function test_roles_cannot_access_other_role_pages(): void
    {
        $user = User::factory()->create([
            'active_session_token' => str_repeat('x', 60),
        ]);
        $operator = Operator::factory()->create();

        // Peserta cannot access admin or operator
        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('admin.operators.index'))
            ->assertRedirect(route('admin.login'));

        $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('operator.dashboard'))
            ->assertRedirect(route('operator.login'));

        // Operator cannot access admin
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->actingAs($operator, 'operator')
            ->get(route('admin.operators.index'))
            ->assertRedirect(route('admin.login'));

        // Admin cannot access operator
        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->withSession(['admin_authenticated' => true])
            ->get(route('operator.dashboard'))
            ->assertRedirect(route('operator.login'));
    }
}
