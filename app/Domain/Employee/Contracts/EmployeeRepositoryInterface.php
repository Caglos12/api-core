<?php

declare(strict_types=1);

namespace App\Domain\Employee\Contracts;

use App\Infrastructure\Persistence\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Puerto de persistencia de empleados. Los casos de uso dependen de esta interfaz,
 * no de Eloquent: en pruebas unitarias se sustituye por un doble (Mockery).
 */
interface EmployeeRepositoryInterface
{
    /** Listado con filtros/orden/paginación tomados del request (spatie/laravel-query-builder). */
    public function paginate(int $perPage): LengthAwarePaginator;

    /** Mismos filtros que el listado, sin paginar (exportaciones). @return Collection<int, Employee> */
    public function filtered(): Collection;

    /** @param array<string, mixed> $attributes */
    public function create(array $attributes): Employee;

    /** @param array<string, mixed> $attributes */
    public function update(Employee $employee, array $attributes): Employee;

    public function delete(Employee $employee): void;
}
