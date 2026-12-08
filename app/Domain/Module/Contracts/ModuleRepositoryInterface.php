<?php

declare(strict_types=1);

namespace App\Domain\Module\Contracts;

use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface ModuleRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Module> */
    public function filtered(): Collection;

    /** Todos los módulos ordenados (para armar árbol / matriz). @return Collection<int, Module> */
    public function allOrdered(bool $onlyActive = false): Collection;

    public function findById(int $id): Module;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Module;

    /** @param array<string, mixed> $attributes */
    public function update(Module $module, array $attributes): Module;

    public function delete(Module $module): void;

    public function hasChildren(Module $module): bool;

    /** @return list<int> ids de todos los descendientes */
    public function descendantIds(Module $module): array;
}
