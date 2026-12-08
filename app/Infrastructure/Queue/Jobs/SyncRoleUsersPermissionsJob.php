<?php

declare(strict_types=1);

namespace App\Infrastructure\Queue\Jobs;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Propaga los permisos de un perfil a todos sus usuarios (respetando grants/revokes).
 * Corre en la cola "permissions" (Redis). Es único mientras espera en cola:
 * si el perfil se edita varias veces seguidas solo se procesa una vez con el estado final.
 */
final class SyncRoleUsersPermissionsJob implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [5, 30, 120];

    public function __construct(public readonly int $roleId)
    {
        $this->onQueue('permissions');
    }

    public function uniqueId(): string
    {
        return (string) $this->roleId;
    }

    public function handle(PermissionSynchronizerInterface $synchronizer): void
    {
        $role = Role::query()->find($this->roleId);

        if ($role === null) {
            return;
        }

        $affected = $synchronizer->syncRoleUsers($role);

        Log::info('Permisos de perfil propagados', ['role_id' => $role->id, 'users' => $affected]);
    }
}
