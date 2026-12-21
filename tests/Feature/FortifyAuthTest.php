<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FortifyAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_available(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSeeText('Accédez à votre espace')
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false);
    }

    public function test_dashboard_sidebar_always_displays_logout_in_guest_local_session(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Se déconnecter')
            ->assertSee(route('logout'), false);
    }

    public function test_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@jarjinia.local',
            'password' => 'password',
        ]);

        $this->post(route('login'), [
            'email' => 'admin@jarjinia.local',
            'password' => 'password',
        ])
            ->assertRedirect('/');

        $this->assertAuthenticatedAs($user);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Se déconnecter')
            ->assertSee(route('logout'), false);

        $this->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_invalid_credentials_show_a_login_error(): void
    {
        $this->post(route('login'), [
            'email' => 'unknown@jarjinia.local',
            'password' => 'wrong-password',
        ])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_production_workspace_redirects_guests_to_login(): void
    {
        app()->detectEnvironment(fn (): string => 'production');

        $this->get('/')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
