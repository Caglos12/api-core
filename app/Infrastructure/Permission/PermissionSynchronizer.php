<?php

declare(strict_types=1);

namespace App\Infrastructure\Permission;

use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Permission\Enums\OverrideType;
use App\Domain\Permission\Enums\PermissionAction;
use App\Infrastructure\Cache\MenuCache;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final class PermissionSynchronizer implements PermissionSynchronizerInterface
{
    public const GUARD = 'web';

    private const CHUNK = 200;

    public function __construct(
        private readonly PermissionRegistrar $registrar,
        private readonly MenuCache $menuCache,
    ) {}

    public function generateModulePermissions(Module $module): void
    {
        foreach (PermissionAction::cases() as $action) {
            Permission::query()->firstOrCreate(
                ['module_id' => $module->id, 'action' => $action->value],
                ['name' => $action->permissionFor($module->key), 'guard_name' => self::GUARD],
            );
        }

        $this->flushCaches();
    }

    public function syncUser(User $user, ?array $rolePermissionIds = null): void
    {
        $user->loadMissing(['roles', 'permissionOverrides']);

        if ($rolePermissionIds === null) {
            $role = $user->primaryRole();
            $rolePermissionIds = $role instanceof Role ? $this->rolePermissionIds($role) : [];
        }

        $grants = [];
        $revokes = [];

        foreach ($user->permissionOverrides as $override) {
            if ($override->type === OverrideType::Grant) {
                $grants[] = $override->permission_id;
            } else {
                $revokes[] = $override->permission_id;
            }
        }

        $effective = array_values(array_diff(
            array_unique(array_merge($rolePermissionIds, $grants)),
            $revokes,
        ));

        $user->permissions()->sync($effective);
        $user->unsetRelation('permissions');

        $this->menuCache->forgetUser($user->id);
    }

    public function syncRoleUsers(Role $role): int
    {
        $rolePermissionIds = $this->rolePermissionIds($role);
        $count = 0;

        User::query()
            ->role($role)
            ->with(['roles', 'permissionOverrides'])
            ->chunkById(self::CHUNK, function (Collection $users) use ($rolePermissionIds, &$count): void {
                DB::transaction(function () use ($users, $rolePermissionIds, &$count): void {
                    foreach ($users as $user) {
                        /** @var User $user */
                        $this->syncUser($user, $rolePermissionIds);
                        $count++;
                    }
                });
            });

        $this->flushCaches();

        return $count;
    }

    public function resolvePermissionIds(iterable $matrix): array
    {
        $items = collect($matrix);

        if ($items->isEmpty()) {
            return [];
        }

        $moduleKeys = Module::query()
            ->whereIn('id', $items->pluck('moduleId')->unique()->all())
            ->pluck('key', 'id');

        $names = [];

        foreach ($items as $item) {
            $key = $moduleKeys[$item->moduleId] ?? null;

            if ($key === null) {
                continue;
            }

            foreach (array_unique($item->actions) as $action) {
                $names[] = PermissionAction::from($action)->permissionFor($key);
            }
        }

        return Permission::query()
            ->where('guard_name', self::GUARD)
            ->whereIn('name', $names)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }

    public function flushCaches(): void
    {
        $this->registrar->forgetCachedPermissions();
        $this->menuCache->flush();
    }

    /** Un perfil inactivo no otorga permisos (los grants individuales sí se respetan). */
    public function rolePermissionIds(Role $role): array
    {
        if (! $role->is_active) {
            return [];
        }

        return DB::table(config('permission.table_names.role_has_permissions'))
            ->where('role_id', $role->id)
            ->pluck('permission_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();
    }
}
