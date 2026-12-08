<?php

declare(strict_types=1);

namespace App\Domain\Auth\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InactiveUserException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El usuario está desactivado. Contacte al administrador.');
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'USER_INACTIVE';
    }
}
