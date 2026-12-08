<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Application\Role\DTOs\UpdateRoleData;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\Role\Exceptions\ProtectedRoleException;
use App\Infrastructure\Persistence\Models\Role;

final readonly class UpdateRoleUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    public function execute(Role $role, UpdateRoleData $data): Role
    {
        if ($role->isSuperAdmin()) {
            throw new ProtectedRoleException;
        }

        $this->roles->update($role, $data->attributes());

        return $this->roles->findById($role->id);
    }
}
