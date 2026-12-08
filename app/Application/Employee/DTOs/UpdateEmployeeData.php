<?php

declare(strict_types=1);

namespace App\Application\Employee\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * Actualización parcial: los campos no enviados quedan como Optional y no se tocan.
 * El estado (is_active) se cambia en su propio endpoint (permiso "deactivate").
 */
#[MapName(SnakeCaseMapper::class)]
final class UpdateEmployeeData extends Data
{
    public function __construct(
        public string|Optional $firstName = new Optional,
        public string|Optional $lastName = new Optional,
        public string|Optional $curp = new Optional,
        public string|Optional $rfc = new Optional,
        public string|Optional $birthDate = new Optional,
        public string|Optional $position = new Optional,
        public string|Optional $address = new Optional,
        public string|null|Optional $personalEmail = new Optional,
        public string|Optional $institutionalEmail = new Optional,
        public string|Optional $phone = new Optional,
        public string|Optional $emergencyContactName = new Optional,
        public string|Optional $emergencyContactPhone = new Optional,
    ) {}

    /** @return array<string, mixed> solo los campos enviados */
    public function attributes(): array
    {
        return $this->toArray();
    }
}
