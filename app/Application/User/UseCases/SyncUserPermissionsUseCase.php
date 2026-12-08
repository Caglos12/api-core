<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Permission\Enums\OverrideType;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Persistence\Models\UserPermissionOverride;
use Illuminate\Support\Facades\DB;

/**
 * Recibe la matriz COMPLETA de permisos deseada para el usuario y la guarda como
 * diferencias respecto a su perfil (grants / revokes). Así, cuando el perfil cambie,
 * el usuario recibe los cambios del perfil pero conserva sus excepciones.
 */
final readonly class SyncUserPermissionsUseCase
{
    public function __construct(private PermissionSynchronizerInterface $permissions) {}

    /**
     * @param  iterable<ModulePermissionData>  $matrix
     * @return array{grants: int, revokes: int}
     */
    public function execute(User $user, iterable $matrix): array
    {
        $desired = $this->permissions->resolvePermissionIds($matrix);

        $user->loadMissing('roles');
        $role = $user->primaryRole();
        $roleIds = $role instanceof Role ? $this->permissions->rolePermissionIds($role) : [];

        $grants = array_values(array_diff($desired, $roleIds));
        $revokes = array_values(array_diff($roleIds, $desired));

        DB::transaction(function () use ($user, $grants, $revokes, $roleIds): void {
            $user->permissionOverrides()->delete();

            $now = now();
            $rows = [];

            foreach ([OverrideType::Grant->value => $grants, OverrideType::Revoke->value => $revokes] as $type => $ids) {
                foreach ($ids as $permissionId) {
                    $rows[] = [
                        'user_id' => $user->id,
                        'permission_id' => $permissionId,
                        'type' => $type,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            if ($rows !== []) {
                UserPermissionOverride::query()->insert($rows);
            }

            $user->unsetRelation('permissionOverrides');
            $this->permissions->syncUser($user, $roleIds);
        });

        activity('permissions')
            ->performedOn($user)
            ->event('user_permissions_synced')
            ->withProperties(['grants' => $grants, 'revokes' => $revokes])
            ->log('Permisos del usuario actualizados');

        return ['grants' => count($grants), 'revokes' => count($revokes)];
    }
}
