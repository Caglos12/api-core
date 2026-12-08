<?php

declare(strict_types=1);

namespace App\Application\Permission\Support;

use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Enums\PermissionAction;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use Closure;
use Illuminate\Support\Collection;

/**
 * Arma la matriz módulo × acción (7 columnas) que consume la pantalla de permisos.
 */
final readonly class PermissionMatrixBuilder
{
    public function __construct(private ModuleRepositoryInterface $modules) {}

    /**
     * @param  Closure(int $permissionId): mixed  $cell  valor de cada celda
     * @return list<array<string, mixed>>
     */
    public function build(Closure $cell): array
    {
        /** @var Collection<int, Collection<string, int>> $permissionIds module_id => [action => permission_id] */
        $permissionIds = Permission::query()
            ->whereNotNull('module_id')
            ->get(['id', 'module_id', 'action'])
            ->groupBy('module_id')
            ->map(static fn (Collection $perms) => $perms->mapWithKeys(
                static fn (Permission $p): array => [$p->action->value => $p->id],
            ));

        return $this->depthFirst($this->modules->allOrdered())
            ->map(static function (array $item) use ($permissionIds, $cell): array {
                /** @var Module $module */
                [$module, $depth] = $item;
                $ids = $permissionIds->get($module->id, collect());
                $actions = [];

                foreach (PermissionAction::cases() as $action) {
                    $id = $ids->get($action->value);
                    $actions[$action->value] = $id === null ? null : $cell((int) $id);
                }

                return [
                    'module_id' => $module->id,
                    'parent_id' => $module->parent_id,
                    'depth' => $depth,
                    'key' => $module->key,
                    'name' => $module->name,
                    'is_active' => $module->is_active,
                    'actions' => $actions,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Ordena la lista plana como el árbol del menú (padre, hijos…, siguiente padre).
     *
     * @param  Collection<int, Module>  $modules
     * @return Collection<int, array{0: Module, 1: int}>
     */
    private function depthFirst(Collection $modules): Collection
    {
        $byParent = $modules->groupBy(static fn (Module $m): int => $m->parent_id ?? 0);
        $result = collect();

        $walk = static function (int $parentId, int $depth) use (&$walk, $byParent, $result): void {
            foreach ($byParent->get($parentId, collect()) as $module) {
                $result->push([$module, $depth]);
                $walk($module->id, $depth + 1);
            }
        };

        $walk(0, 0);

        return $result;
    }
}
