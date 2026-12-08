<?php

declare(strict_types=1);

namespace App\Http\Rules;

use App\Domain\Employee\ValueObjects\Curp;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Regla de validación que delega en el objeto de valor del dominio. */
final class CurpRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Curp::isValid($value)) {
            $fail('La CURP no es válida. Revisa los 18 caracteres.');
        }
    }
}
