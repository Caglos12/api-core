<?php

declare(strict_types=1);

namespace App\Domain\User\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class SelfActionNotAllowedException extends DomainException
{
    public function __construct(string $action = 'realizar esta acción')
    {
        parent::__construct("No puede {$action} sobre su propio usuario.");
    }

    public function status(): int
    {
        return 403;
    }

    public function errorCode(): string
    {
        return 'SELF_ACTION_NOT_ALLOWED';
    }
}
