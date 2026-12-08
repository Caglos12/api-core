<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Repositories;

use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

final class EloquentEmployeeRepository implements EmployeeRepositoryInterface
{
    public function paginate(int $perPage): LengthAwarePaginator
    {
        return $this->query()->paginate($perPage)->withQueryString();
    }

    public function filtered(): Collection
    {
        return $this->query()->get();
    }

    public function create(array $attributes): Employee
    {
        return Employee::query()->create($attributes);
    }

    public function update(Employee $employee, array $attributes): Employee
    {
        $employee->fill($attributes)->save();

        return $employee;
    }

    public function delete(Employee $employee): void
    {
        $employee->delete();
    }

    /** @return QueryBuilder<Employee> */
    private function query(): QueryBuilder
    {
        return QueryBuilder::for(Employee::class)
            ->allowedFilters([
                AllowedFilter::partial('position'),
                AllowedFilter::exact('is_active'),
                AllowedFilter::callback('search', static function (Builder $query, mixed $value): void {
                    $term = '%'.trim((string) $value).'%';
                    $query->where(static fn (Builder $q) => $q
                        ->where('first_name', 'like', $term)
                        ->orWhere('last_name', 'like', $term)
                        ->orWhere('curp', 'like', $term)
                        ->orWhere('rfc', 'like', $term)
                        ->orWhere('institutional_email', 'like', $term));
                }),
            ])
            ->allowedSorts([
                'id',
                'first_name',
                'last_name',
                'position',
                'birth_date',
                'is_active',
                'created_at',
                // "Nombre completo": apellidos y luego nombre
                AllowedSort::callback('full_name', static function (Builder $query, bool $descending): void {
                    $direction = $descending ? 'desc' : 'asc';
                    $query->orderBy('last_name', $direction)->orderBy('first_name', $direction);
                }),
                ])
            ->defaultSort('full_name');
    }
}
