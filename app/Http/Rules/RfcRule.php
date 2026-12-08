<?php

declare(strict_types=1);

namespace App\Http\Rules;

use App\Domain\Employee\ValueObjects\Rfc;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class RfcRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Rfc::isValid($value)) {
            $fail('El RFC no es válido. Debe tener 13 caracteres (persona física).');
        }
    }
}
