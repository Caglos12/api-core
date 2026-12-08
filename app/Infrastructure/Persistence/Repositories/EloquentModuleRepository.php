<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class EloquentModuleRepository implements ModuleRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage)->withQueryString();
    }

    public function filtered(): Collection
    {
        return $this->query()->get();
    }

    public function allOrdered(bool $onlyActive = false): Collection
    {
        return Module::query()
            ->when($onlyActive, static fn (Builder $q) => $q->where('is_active', true))
            ->orderBy('order')
            ->orderBy('name')
            ->get();
    }

    public function findById(int $id): Module
    {
        return Module::query()->with(['parent', 'permissions'])->findOrFail($id);
    }

    public function create(array $attributes): Module
    {
        return Module::query()->create($attributes);
    }

    public function update(Module $module, array $attributes): Module
    {
        $module->fill($attributes)->save();

        return $module;
    }

    public function delete(Module $module): void
    {
        $module->delete();
    }

    public function hasChildren(Module $module): bool
    {
        return Module::query()->where('parent_id', $module->id)->exists();
    }

    public function descendantIds(Module $module): array
    {
        $ids = [];
        $frontier = [$module->id];

        while ($frontier !== []) {
            $children = Module::query()->whereIn('parent_id', $frontier)->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $children = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $children);
            $frontier = $children;
        }

        return $ids;
    }

    /** @return QueryBuilder<Module> */
    private function query(): QueryBuilder
    {
        return QueryBuilder::for(Module::class)
            ->with('parent')
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::partial('key'),
                AllowedFilter::exact('is_active'),
                AllowedFilter::callback('parent_id', static function (Builder $query, mixed $value): void {
                    $value === 'null' || $value === null || $value === ''
                        ? $query->whereNull('parent_id')
                        : $query->where('parent_id', (int) $value);
                }),
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $term = '%'.trim((string) $value).'%';
                    $query->where(static fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('key', 'like', $term));
                }),
            ])
            ->allowedSorts(['id', 'name', 'key', 'order', 'is_active', 'created_at'])
            ->defaultSort('order');
    }
}
