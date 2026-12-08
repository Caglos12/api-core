<?php

namespace Database\Factories;

use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $display = ucfirst(fake()->unique()->words(2, true));

        return [
            'name' => Str::slug($display),
            'display_name' => $display,
            'description' => fake()->sentence(),
            'is_active' => true,
            'guard_name' => 'web',
        ];
    }
}
