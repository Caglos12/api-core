<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;

final readonly class ToggleEmployeeStatusUseCase
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    public function execute(Employee $employee, bool $isActive): Employee
    {
        return $this->employees->update($employee, ['is_active' => $isActive]);
    }
}
