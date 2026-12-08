<?php

declare(strict_types=1);

namespace App\Domain\Employee\ValueObjects;

use DateTimeInterface;
use InvalidArgumentException;

/**
 * Registro Federal de Contribuyentes de persona física (13 caracteres):
 *   GOMC 900115 RL 9  → 4 letras + fecha AAMMDD + homoclave (2) + verificador (dígito o "A").
 */
final readonly class Rfc
{
    public const PATTERN = '/^[A-ZÑ&]{4}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[A-Z\d]{2}[A\d]$/u';

    private function __construct(public string $value) {}

    public static function from(string $value): self
    {
        $value = mb_strtoupper(trim($value));

        if (! self::isValid($value)) {
            throw new InvalidArgumentException("RFC inválido: {$value}");
        }

        return new self($value);
    }

    public static function isValid(string $value): bool
    {
        return preg_match(self::PATTERN, mb_strtoupper(trim($value))) === 1;
    }

    /** ¿La fecha del RFC (AAMMDD) corresponde a esa fecha de nacimiento? */
    public function matchesBirthDate(DateTimeInterface $date): bool
    {
        return mb_substr($this->value, 4, 6) === $date->format('ymd');
    }
}
