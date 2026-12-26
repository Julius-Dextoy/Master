<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_user_can_log_in_and_log_out(): void
    {
        $user = User::factory()->mobile()->create();
        $token = $this->postJson('/api/login', ['username' => $user->username, 'password' => 'password'])
            ->assertOk()->assertJsonPath('user.permissions', ['home'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_wrong_password_and_web_roles_get_no_token(): void
    {
        $mobileUser = User::factory()->mobile()->create();
        $webUser = User::factory()->create();

        $this->postJson('/api/login', ['username' => $mobileUser->username, 'password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/api/login', ['username' => $webUser->username, 'password' => 'password'])->assertUnprocessable();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_guest_cannot_use_the_api(): void
    {
        $this->postJson('/api/logout')->assertUnauthorized();
    }

    public function test_token_of_a_deactivated_account_is_rejected(): void
    {
        $user = User::factory()->mobile()->inactive()->create();

        $this->withToken($user->createToken('mobile')->plainTextToken)->postJson('/api/logout')->assertUnauthorized();
    }
}
