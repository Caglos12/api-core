<?php

declare(strict_types=1);

namespace App\Application\Module\Support;

use App\Domain\Permission\Enums\PermissionAction;
use App\Infrastructure\Persistence\Models\Module;
use Closure;
use Illuminate\Support\Collection;

final class ModuleTreeBuilder
{
    /**
     * @param  Collection<int, Module>  $modules  lista plana ya ordenada
     * @param  Closure(Module): list<string>  $actionsResolver  acciones permitidas por módulo
     * @param  bool  $pruneWithoutList  quita nodos sin "list" y sin hijos visibles (menú)
     * @return array<int, array<string, mixed>>
     */
    public function build(Collection $modules, Closure $actionsResolver, bool $pruneWithoutList = false): array
    {
        $byParent = $modules->groupBy(static fn (Module $m): int => $m->parent_id ?? 0);

        return $this->branch($byParent, 0, $actionsResolver, $pruneWithoutList);
    }

    /**
     * @param  Collection<int|string, Collection<int, Module>>  $byParent
     * @return array<int, array<string, mixed>>
     */
    private function branch(Collection $byParent, int $parentId, Closure $actionsResolver, bool $prune): array
    {
        $nodes = [];

        foreach ($byParent->get($parentId, collect()) as $module) {
            $children = $this->branch($byParent, $module->id, $actionsResolver, $prune);
            $actions = $actionsResolver($module);

            if ($prune && $children === [] && ! in_array(PermissionAction::List->value, $actions, true)) {
                continue;
            }

            $nodes[] = [
                'id' => $module->id,
                'parent_id' => $module->parent_id,
                'key' => $module->key,
                'name' => $module->name,
                'icon' => $module->icon,
                'route' => $module->route,
                'order' => $module->order,
                'is_active' => $module->is_active,
                'permissions' => $actions,
                'children' => $children,
            ];
        }

        return $nodes;
    }
}
