<?php

namespace Database\Seeders;

use App\Application\Module\DTOs\CreateModuleData;
use App\Application\Module\UseCases\CreateModuleUseCase;
use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Database\Seeder;

/**
 * Menú base del sistema. Las keys "users", "roles", "modules", "audit" y "employees" son las que
 * usan las rutas de la API (permission:users.list, etc.); no las cambie.
 */
class ModuleSeeder extends Seeder
{
    public function run(CreateModuleUseCase $createModule): void
    {
        $tree = [
            ['key' => 'security', 'name' => 'Seguridad', 'icon' => 'pi pi-shield', 'route' => null, 'order' => 1, 'children' => [
                ['key' => 'users', 'name' => 'Usuarios', 'icon' => 'pi pi-users', 'route' => '/seguridad/usuarios', 'order' => 1],
                ['key' => 'roles', 'name' => 'Perfiles', 'icon' => 'pi pi-id-card', 'route' => '/seguridad/perfiles', 'order' => 2],
                ['key' => 'modules', 'name' => 'Módulos', 'icon' => 'pi pi-sitemap', 'route' => '/seguridad/modulos', 'order' => 3],
            ]],
            ['key' => 'audit', 'name' => 'Auditoría', 'icon' => 'pi pi-history', 'route' => '/auditoria', 'order' => 2],
            ['key' => 'employees', 'name' => 'Empleados', 'icon' => 'pi pi-briefcase', 'route' => '/empleados', 'order' => 3],
        ];

        foreach ($tree as $node) {
            $this->createNode($createModule, $node, null);
        }
    }

    /** @param array<string, mixed> $node */
    private function createNode(CreateModuleUseCase $createModule, array $node, ?int $parentId): void
    {
        $module = Module::query()->where('key', $node['key'])->first()
            ?? $createModule->execute(new CreateModuleData(
                key: $node['key'],
                name: $node['name'],
                parentId: $parentId,
                icon: $node['icon'],
                route: $node['route'],
                order: $node['order'],
            ));

        foreach ($node['children'] ?? [] as $child) {
            $this->createNode($createModule, $child, $module->id);
        }
    }
}
