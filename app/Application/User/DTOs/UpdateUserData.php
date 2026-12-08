<?php

declare(strict_types=1);

namespace App\Application\User\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Optional;

/**
 * Actualización parcial: los campos no enviados quedan como Optional y no se tocan.
 * El estado (is_active) se cambia en su propio endpoint (permiso "deactivate").
 */
#[MapName(SnakeCaseMapper::class)]
final class UpdateUserData extends Data
{
    public function __construct(
        public string|Optional $name = new Optional,
        public string|Optional $email = new Optional,
        public string|Optional $password = new Optional,
        public int|Optional $roleId = new Optional,
    ) {}

    /** @return array<string, mixed> atributos del modelo (sin role_id) */
    public function attributes(): array
    {
        return array_diff_key($this->toArray(), ['role_id' => true]);
    }
}
