<?php

declare(strict_types=1);

namespace App\Domain\Module\Exceptions;

use App\Domain\Shared\Exceptions\DomainException;

final class InvalidModuleParentException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Un módulo no puede ser padre de sí mismo ni de uno de sus ancestros.');
    }

    public function errorCode(): string
    {
        return 'INVALID_MODULE_PARENT';
    }
}
