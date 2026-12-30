<?php

namespace Database\Seeders;

use App\Enums\Module;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $webModules = array_filter(Module::cases(), fn (Module $module): bool => $module !== Module::Home);
        $staffModules = array_filter(
            $webModules,
            fn (Module $module): bool => ! in_array($module, [Module::Users, Module::Roles, Module::Settings], true),
        );

        $superAdmin = $this->role('Super Admin', 'Full system oversight', $webModules);
        $this->role('Admin/Staff', 'Daily lending operations', $staffModules);
        $this->role('Collector', 'Field collection through the mobile app', [
            Module::Home, Module::Borrowers, Module::Loans, Module::Transactions, Module::Concerns,
        ]);
        $this->role('Borrower', 'Own loan information through the mobile app', [
            Module::Home, Module::Loans, Module::Transactions,
        ]);

        foreach (Setting::DEFAULTS as $name => $value) {
            Setting::firstOrCreate(['name' => $name], ['value' => $value]);
        }

        if (! $superAdmin->users()->exists()) {
            $password = Str::password(16, symbols: false);
            User::create(['username' => 'superadmin', 'password' => $password, 'role_id' => $superAdmin->id]);
            $this->command?->warn("Super Admin created. Username: superadmin  Password: {$password}");
        }
    }

    /**
     * @param  array<int, Module>  $modules
     */
    private function role(string $name, string $description, array $modules): Role
    {
        return Role::firstOrCreate(['name' => $name], [
            'description' => $description,
            'views' => array_column($modules, 'value'),
        ]);
    }
}
