<?php

declare(strict_types=1);

namespace App\Domain\Shared\Exceptions;

use RuntimeException;

/**
 * Excepción base de reglas de negocio. El renderizador de la API la
 * convierte en una respuesta estandarizada con su código HTTP y código de error.
 */
abstract class DomainException extends RuntimeException
{
    public function status(): int
    {
        return 422;
    }

    public function errorCode(): string
    {
        return 'DOMAIN_ERROR';
    }

    /**
     * @return array<string, mixed>|null
     */
    public function details(): ?array
    {
        return null;
    }
}
