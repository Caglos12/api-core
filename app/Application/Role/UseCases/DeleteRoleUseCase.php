<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\Role\Exceptions\ProtectedRoleException;
use App\Domain\Role\Exceptions\RoleInUseException;
use App\Infrastructure\Persistence\Models\Role;

final readonly class DeleteRoleUseCase
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(Role $role): void
    {
        if ($role->isSuperAdmin()) {
            throw new ProtectedRoleException;
        }

        $usersCount = $this->roles->usersCount($role);

        if ($usersCount > 0) {
            throw new RoleInUseException($usersCount);
        }

        $this->roles->delete($role);
        $this->permissions->flushCaches();
    }
}
