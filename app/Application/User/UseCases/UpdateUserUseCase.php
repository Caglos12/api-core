<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Application\User\DTOs\UpdateUserData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\Optional;

/**
 * Actualiza datos del usuario. Si cambia de perfil, se descartan sus excepciones
 * de permisos (grants/revokes) y recibe exactamente los permisos del nuevo perfil.
 */
final readonly class UpdateUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private RoleRepositoryInterface $roles,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(User $user, UpdateUserData $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $attributes = $data->attributes();

            if ($attributes !== []) {
                $this->users->update($user, $attributes);
            }

            $user->loadMissing('roles');

            if (! $data->roleId instanceof Optional && $user->primaryRole()?->id !== $data->roleId) {
                $role = $this->roles->findById($data->roleId);

                $user->syncRoles([$role]);
                $user->permissionOverrides()->delete();
                $user->unsetRelation('permissionOverrides');

                $this->permissions->syncUser($user->load('roles'));
            }

            return $user->load(['roles', 'permissions']);
        });
    }
}
