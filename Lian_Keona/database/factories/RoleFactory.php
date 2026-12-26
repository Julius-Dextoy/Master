<?php

namespace Database\Factories;

use App\Enums\Module;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Role ????##'),
            'description' => fake()->sentence(3),
            'views' => [Module::Dashboard->value],
        ];
    }

    public function mobile(): static
    {
        return $this->state(['views' => [Module::Home->value]]);
    }
}
