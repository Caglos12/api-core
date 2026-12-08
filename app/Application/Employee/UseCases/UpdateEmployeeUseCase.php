<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Application\Employee\DTOs\UpdateEmployeeData;
use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;

final readonly class UpdateEmployeeUseCase
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    public function execute(Employee $employee, UpdateEmployeeData $data): Employee
    {
        $attributes = $data->attributes();

        if ($attributes === []) {
            return $employee;
        }

        return $this->employees->update($employee, $attributes);
    }
}
