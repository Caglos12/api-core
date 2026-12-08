<?php

namespace Database\Seeders;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Permission\Enums\PermissionAction;
use App\Infrastructure\Persistence\Models\Permission;
use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(PermissionSynchronizerInterface $permissions): void
    {
        // Pasa todas las verificaciones vía Gate::before (no necesita permisos asignados)
        Role::query()->firstOrCreate(
            ['name' => Role::SUPER_ADMIN, 'guard_name' => 'web'],
            ['display_name' => 'Super Administrador', 'description' => 'Acceso total al sistema.', 'is_active' => true],
        );

        $admin = Role::query()->firstOrCreate(
            ['name' => 'admin', 'guard_name' => 'web'],
            ['display_name' => 'Administrador', 'description' => 'Todos los permisos de todos los módulos.', 'is_active' => true],
        );
        $admin->permissions()->sync(Permission::query()->whereNotNull('module_id')->pluck('id'));

        $viewer = Role::query()->firstOrCreate(
            ['name' => 'viewer', 'guard_name' => 'web'],
            ['display_name' => 'Consulta', 'description' => 'Solo listar y ver.', 'is_active' => true],
        );
        $viewer->permissions()->sync(
            Permission::query()
                ->whereIn('action', [PermissionAction::List->value, PermissionAction::View->value])
                ->pluck('id'),
        );

        $permissions->flushCaches();

        // Si el seeder se vuelve a correr (p. ej. tras agregar un módulo nuevo),
        // los usuarios que ya tienen estos perfiles reciben los permisos nuevos.
        $permissions->syncRoleUsers($admin);
        $permissions->syncRoleUsers($viewer);
    }
}
