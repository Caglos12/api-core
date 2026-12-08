<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class EloquentRoleRepository implements RoleRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage)->withQueryString();
    }

    public function filtered(): Collection
    {
        return $this->query()->get();
    }

    public function findById(int $id): Role
    {
        return Role::query()->with('permissions')->withCount('users')->findOrFail($id);
    }

    public function create(array $attributes): Role
    {
        /** @var Role */
        return Role::create($attributes + ['guard_name' => 'web']);
    }

    public function update(Role $role, array $attributes): Role
    {
        $role->fill($attributes)->save();

        return $role;
    }

    public function delete(Role $role): void
    {
        $role->delete();
    }

    public function usersCount(Role $role): int
    {
        return User::query()->role($role)->count();
    }

    /** @return QueryBuilder<Role> */
    private function query(): QueryBuilder
    {
        return QueryBuilder::for(Role::class)
            ->withCount('users')
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::partial('display_name'),
                AllowedFilter::exact('is_active'),
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $term = '%'.trim((string) $value).'%';
                    $query->where(static fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('display_name', 'like', $term));
                }),
            ])
            ->allowedSorts(['id', 'name', 'display_name', 'is_active', 'created_at', 'users_count'])
            ->defaultSort('display_name');
    }
}
