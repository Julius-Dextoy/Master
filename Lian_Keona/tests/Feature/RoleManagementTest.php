<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->admin = User::factory()->for(Role::factory()->create(['views' => ['users', 'roles']]))->create();
        $this->actingAs($this->admin);
    }

    public function test_role_is_created_updated_and_removed(): void
    {
        $this->post('/roles', ['name' => 'Cashier', 'description' => 'Counter', 'views' => ['dashboard', 'transactions']])->assertSessionHasNoErrors();
        $role = Role::where('name', 'Cashier')->sole();
        $this->assertSame(['dashboard', 'transactions'], $role->views);
        $this->get('/roles')->assertSee('Dashboard, Transactions');

        $this->put("/roles/{$role->id}/access", ['name' => 'Cashier', 'views' => ['transactions', 'archive', 'restore']])->assertSessionHasNoErrors();
        $this->assertSame(['transactions', 'archive', 'restore'], $role->refresh()->views);
        $this->assertDatabaseHas('tbl_logs', ['action' => 'role updated', 'user_id' => $this->admin->id]);

        $this->delete("/roles/{$role->id}")->assertSessionHasNoErrors();
        $this->assertModelMissing($role);
    }

    public function test_invalid_permissions_are_rejected(): void
    {
        foreach ([[], ['unknown'], ['restore'], ['home', 'users']] as $views) {
            $this->post('/roles', ['name' => 'Cashier', 'views' => $views])->assertInvalid();
        }

        $this->post('/roles', ['name' => $this->admin->role->name, 'views' => ['loans']])->assertSessionHasErrors('name');
        $this->assertDatabaseMissing('tbl_roles', ['name' => 'Cashier']);
    }

    public function test_role_with_accounts_keeps_its_kind_and_cannot_be_removed(): void
    {
        $collector = Role::factory()->has(User::factory())->create(['views' => ['home', 'borrowers']]);

        $this->put("/roles/{$collector->id}/access", ['name' => 'Collector', 'views' => ['dashboard']])->assertSessionHasErrors('views');
        $this->put("/roles/{$collector->id}/access", ['name' => 'Collector', 'views' => ['home', 'loans']])->assertSessionHasErrors('views');
        $this->put("/roles/{$this->admin->role_id}/access", ['name' => 'Admin', 'views' => ['users']])->assertSessionHasErrors('views');
        $this->delete("/roles/{$collector->id}")->assertSessionHasErrors('role');

        $this->assertSame(['home', 'borrowers'], $collector->refresh()->views);
    }

    public function test_roles_are_filtered_by_app(): void
    {
        $mobile = Role::factory()->mobile()->create(['name' => 'Field Role']);

        $this->get('/roles?area=Mobile%20App')->assertSee($mobile->name)->assertDontSee($this->admin->role->name.'</td>', false);
        $this->get('/roles?area=Web%20Portal')->assertDontSee($mobile->name);
    }
}
