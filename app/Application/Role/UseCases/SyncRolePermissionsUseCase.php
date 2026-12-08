<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\Role\Exceptions\ProtectedRoleException;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Queue\Jobs\SyncRoleUsersPermissionsJob;

/**
 * Reemplaza la matriz de permisos del perfil y encola la propagación
 * a TODOS los usuarios con ese perfil (conservando sus grants/revokes).
 */
final readonly class SyncRolePermissionsUseCase
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    /**
     * @param  iterable<ModulePermissionData>  $matrix
     * @return int usuarios que serán actualizados
     */
    public function execute(Role $role, iterable $matrix): int
    {
        if ($role->isSuperAdmin()) {
            throw new ProtectedRoleException;
        }

        $ids = $this->permissions->resolvePermissionIds($matrix);
        $changes = $role->permissions()->sync($ids);
        $this->permissions->flushCaches();

        SyncRoleUsersPermissionsJob::dispatch($role->id);

        activity('permissions')
            ->performedOn($role)
            ->event('role_permissions_synced')
            ->withProperties($changes)
            ->log('Permisos del perfil actualizados');

        return $this->roles->usersCount($role);
    }
}
