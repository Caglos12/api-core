<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Elimina las excepciones del usuario: vuelve a tener exactamente los permisos de su perfil. */
final readonly class ResetUserPermissionsUseCase
{
    public function __construct(private PermissionSynchronizerInterface $permissions) {}

    public function execute(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->permissionOverrides()->delete();
            $user->unsetRelation('permissionOverrides');
            $this->permissions->syncUser($user);
        });

        activity('permissions')
            ->performedOn($user)
            ->event('user_permissions_reset')
            ->log('Permisos del usuario restablecidos al perfil');
    }
}
