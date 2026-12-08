<?php

declare(strict_types=1);

namespace App\Application\Employee\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/** Datos ya validados (StoreEmployeeRequest) para dar de alta un empleado. */
#[MapName(SnakeCaseMapper::class)]
final class CreateEmployeeData extends Data
{
    public function __construct(
        public string $firstName,
        public string $lastName,
        public string $curp,
        public string $rfc,
        public string $birthDate,
        public string $position,
        public string $address,
        public ?string $personalEmail,
        public string $institutionalEmail,
        public string $phone,
        public string $emergencyContactName,
        public string $emergencyContactPhone,
        public bool $isActive = true,
    ) {}

    /** @return array<string, mixed> atributos del modelo (snake_case) */
    public function attributes(): array
    {
        return $this->toArray();
    }
}
