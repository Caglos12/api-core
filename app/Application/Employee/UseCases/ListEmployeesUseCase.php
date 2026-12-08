<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListEmployeesUseCase
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    public function execute(int $perPage): LengthAwarePaginator
    {
        return $this->employees->paginate($perPage);
    }
}
