<?php

declare(strict_types=1);

namespace App\Domain\Permission\Contracts;

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;

/**
 * Materializa los permisos efectivos de cada usuario:
 *   efectivos = (permisos del rol ∪ grants del usuario) − revokes del usuario
 */
interface PermissionSynchronizerInterface
{
    /** Crea los 7 permisos de un módulo (idempotente). */
    public function generateModulePermissions(Module $module): void;

    /**
     * Recalcula los permisos efectivos de un usuario.
     *
     * @param  list<int>|null  $rolePermissionIds  ids ya precalculados del rol (optimización en lotes)
     */
    public function syncUser(User $user, ?array $rolePermissionIds = null): void;

    /** Recalcula a todos los usuarios con el rol. Devuelve cuántos usuarios se actualizaron. */
    public function syncRoleUsers(Role $role): int;

    /**
     * Convierte [{module_id, actions[]}] a ids de permisos.
     *
     * @param  iterable<ModulePermissionData>  $matrix
     * @return list<int>
     */
    public function resolvePermissionIds(iterable $matrix): array;

    /**
     * Ids de permisos que otorga el perfil (vacío si el perfil está inactivo).
     *
     * @return list<int>
     */
    public function rolePermissionIds(Role $role): array;

    /** Invalida cachés (spatie + menús). */
    public function flushCaches(): void;
}
