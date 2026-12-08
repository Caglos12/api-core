<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\Role\Exceptions\ProtectedRoleException;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Queue\Jobs\SyncRoleUsersPermissionsJob;

/**
 * Un perfil inactivo deja de otorgar sus permisos a sus usuarios
 * (se recalculan en segundo plano).
 */
final readonly class ToggleRoleStatusUseCase
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(Role $role, bool $isActive): Role
    {
        if ($role->isSuperAdmin()) {
            throw new ProtectedRoleException;
        }

        $this->roles->update($role, ['is_active' => $isActive]);
        $this->permissions->flushCaches();

        SyncRoleUsersPermissionsJob::dispatch($role->id);

        return $this->roles->findById($role->id);
    }
}
