<?php

declare(strict_types=1);

namespace App\Domain\Employee\ValueObjects;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/**
 * Clave Única de Registro de Población (18 caracteres).
 *
 *   GOMC 900115 H DF RRL 0 9
 *   │    │      │ │  │   │ └ dígito verificador
 *   │    │      │ │  │   └── homoclave: dígito si nació antes del 2000, letra desde el 2000
 *   │    │      │ │  └────── consonantes internas
 *   │    │      │ └───────── entidad de nacimiento
 *   │    │      └─────────── sexo (H, M o X)
 *   │    └────────────────── fecha de nacimiento AAMMDD
 *   └─────────────────────── iniciales
 */
final readonly class Curp
{
    public const PATTERN = '/^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX]'
        .'(AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)'
        .'[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/';

    private const DICTIONARY = '0123456789ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';

    private function __construct(public string $value) {}

    public static function from(string $value): self
    {
        $value = mb_strtoupper(trim($value));

        if (! self::isValid($value)) {
            throw new InvalidArgumentException("CURP inválida: {$value}");
        }

        return new self($value);
    }

    /** Formato, fecha real y dígito verificador. */
    public static function isValid(string $value): bool
    {
        $value = mb_strtoupper(trim($value));

        if (preg_match(self::PATTERN, $value) !== 1) {
            return false;
        }

        $curp = new self($value);

        return checkdate($curp->month(), $curp->day(), $curp->year())
              && (int) $value[17] === self::checkDigit(substr($value, 0, 17));
    }

    /** Calcula el dígito verificador (posición 18) a partir de los primeros 17 caracteres. */
    public static function checkDigit(string $first17): int
    {
        $sum = 0;

        foreach (mb_str_split(mb_strtoupper($first17)) as $index => $char) {
            $sum += (int) mb_strpos(self::DICTIONARY, $char) * (18 - $index);
        }

        return (10 - $sum % 10) % 10;
    }

    public function birthDate(): CarbonImmutable
    {
        return CarbonImmutable::create($this->year(), $this->month(), $this->day())->startOfDay();
    }

    private function year(): int
    {
        // La homoclave (posición 17) es dígito para nacidos antes del 2000 y letra desde el 2000
        $century = ctype_digit($this->value[16]) ? 1900 : 2000;

        return $century + (int) substr($this->value, 4, 2);
    }

    private function month(): int
    {
        return (int) substr($this->value, 6, 2);
    }

    private function day(): int
    {
        return (int) substr($this->value, 8, 2);
    }
}
