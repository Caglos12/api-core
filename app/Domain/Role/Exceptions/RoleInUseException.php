<?php

declare(strict_types=1);

namespace App\Domain\Role\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class RoleInUseException extends DomainException
{
    public function __construct(private readonly int $usersCount)
    {
        parent::__construct("No se puede eliminar el perfil porque tiene {$usersCount} usuario(s) asignado(s).");
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'ROLE_IN_USE';
    }

    public function details(): ?array
    {
        return ['users_count' => $this->usersCount];
    }
}
