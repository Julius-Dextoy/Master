<?php

namespace Tests\Feature;

use App\Enums\Module;
use App\Models\Borrower;
use App\Models\Collector;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Role $collectorRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->for(Role::factory()->create(['views' => [Module::Users->value]]))->create();
        $this->collectorRole = Role::factory()->create(['views' => ['home', 'borrowers', 'loans']]);
        $this->actingAs($this->admin);
    }

    public function test_collector_account_is_linked_and_can_log_in_to_the_app(): void
    {
        $collector = Collector::factory()->create();

        $this->post('/users', $this->account(['collector_id' => $collector->id]))->assertSessionHasNoErrors();

        $this->assertSame('field.one', $collector->refresh()->user->username);
        $this->get('/users')->assertSee($collector->fullName());
        $this->postJson('/api/login', ['username' => 'field.one', 'password' => 'secret-password'])->assertOk()->assertJsonPath('user.type', 'collector');
    }

    public function test_mobile_account_needs_the_matching_unlinked_record(): void
    {
        $linked = Collector::factory()->for(User::factory())->create();

        $this->post('/users', $this->account())->assertSessionHasErrors('collector_id');
        $this->post('/users', $this->account(['collector_id' => $linked->id]))->assertSessionHasErrors('collector_id');
        $this->post('/users', $this->account(['borrower_id' => Borrower::factory()->create()->id]))->assertSessionHasErrors(['collector_id', 'borrower_id']);
        $this->post('/users', $this->account(['username' => $this->admin->username]))->assertSessionHasErrors('username');

        $this->assertDatabaseMissing('tbl_user', ['username' => 'field.one']);
    }

    public function test_blank_password_keeps_the_current_one_and_deactivation_ends_mobile_sessions(): void
    {
        $user = User::factory()->for($this->collectorRole)->create();
        $user->createToken('mobile');
        $password = $user->password;

        $this->put("/users/{$user->id}", ['username' => 'renamed', 'password' => '', 'role_id' => $this->collectorRole->id, 'status' => 'Active'])->assertSessionHasNoErrors();
        $this->assertSame(['renamed', $password, 1], [$user->refresh()->username, $user->password, $user->tokens()->count()]);

        $this->put("/users/{$user->id}/deactivate")->assertSessionHasNoErrors();
        $this->assertSame([false, 0], [$user->refresh()->isActive(), $user->tokens()->count()]);
    }

    public function test_user_cannot_deactivate_the_own_account(): void
    {
        $this->put("/users/{$this->admin->id}/deactivate")->assertSessionHasErrors('user');
        $this->put("/users/{$this->admin->id}", ['username' => 'admin', 'role_id' => $this->admin->role_id, 'status' => 'Inactive'])->assertSessionHasErrors('status');

        $this->assertTrue($this->admin->refresh()->isActive());
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function account(array $changes = []): array
    {
        return [...['username' => 'field.one', 'password' => 'secret-password', 'role_id' => $this->collectorRole->id, 'status' => 'Active'], ...$changes];
    }
}
