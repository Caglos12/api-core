<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Application\Role\DTOs\CreateRoleData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Support\Facades\DB;

final readonly class CreateRoleUseCase
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(CreateRoleData $data): Role
    {
        $role = DB::transaction(function () use ($data): Role {
            $role = $this->roles->create($data->attributes());

            if ($data->permissions !== []) {
                $role->permissions()->sync($this->permissions->resolvePermissionIds($data->permissions));
            }

            return $role;
        });

        $this->permissions->flushCaches();

        return $role->load('permissions')->loadCount('users');
    }
}
