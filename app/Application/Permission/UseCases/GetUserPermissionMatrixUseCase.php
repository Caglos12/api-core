<?php

declare(strict_types=1);

namespace App\Application\Permission\UseCases;

use App\Application\Permission\Support\PermissionMatrixBuilder;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Persistence\Models\UserPermissionOverride;

/**
 * Matriz del usuario. Cada acción indica:
 *  - allowed:   permiso efectivo
 *  - inherited: lo otorga su perfil
 *  - override:  "grant" | "revoke" | null (excepción individual)
 */
final readonly class GetUserPermissionMatrixUseCase
{
    public function __construct(
        private PermissionMatrixBuilder $builder,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    /** @return list<array<string, mixed>> */
    public function execute(User $user): array
    {
        $user->loadMissing(['roles', 'permissions', 'permissionOverrides']);

        $role = $user->primaryRole();
        $fromRole = collect($role instanceof Role ? $this->permissions->rolePermissionIds($role) : [])->flip();
        $effective = $user->permissions->pluck('id')->map(static fn ($id): int => (int) $id)->flip();
        $overrides = $user->permissionOverrides->mapWithKeys(
            static fn (UserPermissionOverride $o): array => [$o->permission_id => $o->type->value],
        );

        return $this->builder->build(static fn (int $id): array => [
            'allowed' => $effective->has($id),
            'inherited' => $fromRole->has($id),
            'override' => $overrides->get($id),
        ]);
    }
}
