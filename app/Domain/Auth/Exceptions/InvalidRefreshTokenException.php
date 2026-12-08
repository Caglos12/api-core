<?php

declare(strict_types=1);

namespace App\Domain\Auth\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidRefreshTokenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('El refresh token es inválido o ha expirado.');
    }

    public function status(): int
    {
        return 401;
    }

    public function errorCode(): string
    {
        return 'INVALID_REFRESH_TOKEN';
    }
}
