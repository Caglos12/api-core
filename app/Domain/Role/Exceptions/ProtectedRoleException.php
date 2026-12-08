<?php

declare(strict_types=1);

namespace App\Domain\Role\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class ProtectedRoleException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El perfil Super Administrador es del sistema y no puede modificarse ni eliminarse.');
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'PROTECTED_ROLE';
    }
}
