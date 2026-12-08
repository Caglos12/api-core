<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

final class EloquentUserRepository implements UserRepositoryInterface
{
    /** Relaciones que SIEMPRE se cargan (eager loading estricto). */
    private const WITH = ['roles'];

    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage)->withQueryString();
    }

    public function filtered(): Collection
    {
        return $this->query()->get();
    }

    public function findById(int $id): User
    {
        return User::query()->with(self::WITH)->findOrFail($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->with(self::WITH)->where('email', $email)->first();
    }

    public function create(array $attributes): User
    {
        return User::query()->create($attributes);
    }

    public function update(User $user, array $attributes): User
    {
        $user->fill($attributes)->save();

        return $user;
    }

    public function delete(User $user): void
    {
        $user->delete();
    }

    /** @return QueryBuilder<User> */
    private function query(): QueryBuilder
    {
        return QueryBuilder::for(User::class)
            ->with(self::WITH)
            ->allowedFilters([
                AllowedFilter::partial('name'),
                AllowedFilter::partial('email'),
                AllowedFilter::exact('is_active'),
                AllowedFilter::callback('role_id', static function (Builder $query, mixed $value): void {
                    $query->whereHas('roles', static fn (Builder $q) => $q->whereIn('roles.id', (array) $value));
                }),
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $term = '%'.trim((string) $value).'%';
                    $query->where(static fn (Builder $q) => $q->where('name', 'like', $term)->orWhere('email', 'like', $term));
                }),
            ])
            ->allowedSorts(['id', 'name', 'email', 'is_active', 'last_login_at', 'created_at'])
            ->defaultSort('-created_at');
    }
}
