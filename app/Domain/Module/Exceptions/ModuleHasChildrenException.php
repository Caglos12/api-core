<?php

declare(strict_types=1);

namespace App\Domain\Module\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class ModuleHasChildrenException extends DomainException
{
    public function __construct()
    {
        parent::__construct('No se puede eliminar un módulo que tiene submódulos. Elimine o mueva primero sus hijos.');
    }

    public function status(): int
    {
        return 409;
    }

    public function errorCode(): string
    {
        return 'MODULE_HAS_CHILDREN';
    }
}
