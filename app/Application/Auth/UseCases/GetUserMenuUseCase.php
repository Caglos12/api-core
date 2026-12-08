<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Module\Support\ModuleTreeBuilder;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Enums\PermissionAction;
use App\Infrastructure\Cache\MenuCache;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;

/**
 * Menú del usuario: módulos activos donde tiene permiso "list" (o algún hijo visible),
 * con las acciones permitidas por módulo para que el front muestre/oculte botones.
 */
final readonly class GetUserMenuUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private ModuleTreeBuilder $tree,
        private MenuCache $cache,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function execute(User $user): array
    {
        return $this->cache->remember($user->id, function () use ($user): array {
            $user->loadMissing(['roles', 'permissions']);

            $isSuperAdmin = $user->isSuperAdmin();
            $granted = $user->permissions->pluck('name')->flip();

            return $this->tree->build(
                $this->modules->allOrdered(onlyActive: true),
                static fn (Module $module): array => $isSuperAdmin
                    ? PermissionAction::values()
                    : array_values(array_filter(
                        PermissionAction::values(),
                        static fn (string $action): bool => $granted->has("{$module->key}.{$action}"),
                    )),
                pruneWithoutList: true,
            );
        });
    }
}
