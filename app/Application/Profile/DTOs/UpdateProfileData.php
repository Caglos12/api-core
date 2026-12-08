<?php

declare(strict_types=1);

namespace App\Application\Profile\DTOs;

use Spatie\LaravelData\Data;

/**
 * Datos que el propio usuario puede cambiar de su cuenta.
 * El perfil (rol), el estado y los permisos solo los cambia un administrador.
 */
final class UpdateProfileData extends Data
{
    public function __construct(
        public string $name,
        public string $email,
    ) {}
}
