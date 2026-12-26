<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Username');
    }

    public function test_valid_login_opens_the_dashboard_and_is_logged(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('tbl_logs', ['user_id' => $user->id, 'action' => 'login']);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['username' => $user->username, 'password' => 'wrong'])
            ->assertSessionHasErrors(['username' => 'Invalid username or password.']);

        $this->assertGuest();
    }

    public function test_deactivated_account_cannot_log_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'This account has been deactivated.']);

        $this->assertGuest();
    }

    public function test_mobile_role_cannot_use_the_web_portal(): void
    {
        $user = User::factory()->mobile()->create();

        $this->post('/login', ['username' => $user->username, 'password' => 'password'])
            ->assertSessionHasErrors(['username' => 'Please use the mobile app to log in.']);

        $this->assertGuest();
    }

    public function test_account_deactivated_during_a_session_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->post('/login', ['username' => $user->username, 'password' => 'password']);
        $user->update(['status' => 'Inactive']);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_logout_ends_the_session_and_is_logged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('tbl_logs', ['user_id' => $user->id, 'action' => 'logout']);
    }

    public function test_repeated_failed_logins_are_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post('/login', ['username' => 'nobody', 'password' => 'wrong'])->assertRedirect();
        }

        $this->post('/login', ['username' => 'nobody', 'password' => 'wrong'])->assertTooManyRequests();
    }
}
