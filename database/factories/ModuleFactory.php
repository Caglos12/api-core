<?php

namespace Database\Factories;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    protected $model = Module::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->word()).' '.fake()->unique()->numberBetween(1, 99999);

        return [
            'parent_id' => null,
            'key' => Str::slug($name, '_'),
            'name' => $name,
            'description' => fake()->sentence(),
            'icon' => 'pi pi-box',
            'route' => '/'.Str::slug($name),
            'order' => fake()->numberBetween(1, 50),
            'is_active' => true,
        ];
    }

    /** Igual que el caso de uso: todo módulo nace con sus 7 permisos. */
    public function configure(): static
    {
        return $this->afterCreating(function (Module $module) {
            app(PermissionSynchronizerInterface::class)->generateModulePermissions($module);
        });
    }

    public function childOf(Module $parent): static
    {
        return $this->state(fn () => ['parent_id' => $parent->id]);
    }
}
