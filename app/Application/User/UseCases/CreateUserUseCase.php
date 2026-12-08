<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Application\User\DTOs\CreateUserData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Crea el usuario, le asigna su perfil y materializa los permisos del perfil. */
final readonly class CreateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(CreateUserData $data): User
    {
        return DB::transaction(function () use ($data): User {
            $role = $this->roles->findById($data->roleId);

            $user = $this->users->create([
                'name' => $data->name,
                'email' => $data->email,
                'password' => $data->password,
                'is_active' => $data->isActive,
            ]);

            $user->syncRoles([$role]);
            $this->permissions->syncUser($user->load(['roles', 'permissionOverrides']));

            return $user->load(['roles', 'permissions']);
        });
    }
}
