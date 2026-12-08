<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;

/** Baja definitiva. La bitácora (activity log) conserva los datos que tenía. */
final readonly class DeleteEmployeeUseCase
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    public function execute(Employee $employee): void
    {
        $this->employees->delete($employee);
    }
}
