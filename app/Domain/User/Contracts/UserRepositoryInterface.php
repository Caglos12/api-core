<?php

declare(strict_types=1);

namespace App\Domain\User\Contracts;

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface UserRepositoryInterface
{
    /** Listado con filtros/orden/paginación tomados del request (spatie/laravel-query-builder). */
    public function paginate(int $perPage): LengthAwarePaginator;

    /** Mismos filtros que el listado, sin paginar (exportaciones). @return Collection<int, User> */
    public function filtered(): Collection;

    public function findById(int $id): User;

    public function findByEmail(string $email): ?User;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): User;

    /** @param array<string, mixed> $attributes */
    public function update(User $user, array $attributes): User;

    public function delete(User $user): void;
}
