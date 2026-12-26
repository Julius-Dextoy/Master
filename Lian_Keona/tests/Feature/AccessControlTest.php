<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_user_without_the_module_sees_access_denied(): void
    {
        $role = Role::factory()->create(['views' => ['loans']]);

        $this->actingAs(User::factory()->for($role)->create())
            ->get('/dashboard')->assertForbidden()->assertSee('Access Denied');
    }

    public function test_menu_lists_only_permitted_modules(): void
    {
        $role = Role::factory()->create(['views' => ['dashboard', 'reports']]);

        $response = $this->actingAs(User::factory()->for($role)->create())->getJson('/menu')->assertOk();

        $this->assertSame(['dashboard', 'reports'], $response->json('data.*.module'));
    }

    public function test_role_changes_apply_on_the_next_login(): void
    {
        $user = User::factory()->create();
        $credentials = ['username' => $user->username, 'password' => 'password'];
        $this->post('/login', $credentials);
        $user->role->update(['views' => ['reports']]);
        $this->app['auth']->forgetGuards();

        $this->get('/dashboard')->assertOk();

        $this->post('/logout');
        $this->post('/login', $credentials);
        $this->get('/dashboard')->assertForbidden();
    }

    public function test_seeded_staff_cannot_manage_users_roles_or_settings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $views = Role::where('name', 'Admin/Staff')->sole()->views;

        $this->assertContains('borrowers', $views);
        $this->assertEmpty(array_intersect(['users', 'roles', 'settings', 'home'], $views));
    }

    public function test_seeding_twice_keeps_one_super_admin_and_edited_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        Role::where('name', 'Collector')->sole()->update(['views' => ['home']]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertSame(['home'], Role::where('name', 'Collector')->sole()->views);
    }
}
