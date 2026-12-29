<?php

namespace Tests\Feature\Auth;

use App\Models\Operator;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_links_to_login_and_register_without_portal_modal(): void
    {
        $response = $this->get(route('landing'));

        $response->assertOk();
        $response->assertSee('href="'.route('login').'"', false);
        $response->assertSee('href="'.route('register').'"', false);
        $response->assertDontSee('id="portal-modal"', false);
        $response->assertDontSee('data-open-portal-modal', false);
    }

    public function test_authenticated_peserta_can_view_dashboard_with_name_and_logout(): void
    {
        $user = User::factory()->create([
            'name' => 'Dina Kusuma',
            'active_session_token' => str_repeat('z', 60),
        ]);

        $response = $this->actingAs($user, 'web')
            ->withSession(['device_token' => $user->active_session_token])
            ->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('Dina Kusuma');
        $response->assertSee('action="'.route('logout').'"', false);
    }

    public function test_guest_admin_and_operator_cannot_access_peserta_dashboard(): void
    {
        // Guest
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        // Admin only
        $this->withSession(['admin_authenticated' => true])
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));

        // Operator only
        $operator = Operator::factory()->create();
        $this->flushSession();
        $this->actingAs($operator, 'operator')
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }
}
