<?php

declare(strict_types=1);

namespace App\Domain\Role\Contracts;

use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface RoleRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator;

    /** @return Collection<int, Role> */
    public function filtered(): Collection;

    public function findById(int $id): Role;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Role;

    /** @param array<string, mixed> $attributes */
    public function update(Role $role, array $attributes): Role;

    public function delete(Role $role): void;

    public function usersCount(Role $role): int;
}
