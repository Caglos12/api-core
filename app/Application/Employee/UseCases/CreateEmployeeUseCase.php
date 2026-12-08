<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Application\Employee\DTOs\CreateEmployeeData;
use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;

final readonly class CreateEmployeeUseCase
{
    public function __construct(private EmployeeRepositoryInterface $employees) {}

    public function execute(CreateEmployeeData $data): Employee
    {
        return $this->employees->create($data->attributes());
    }
}
