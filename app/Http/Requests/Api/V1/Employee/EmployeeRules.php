<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Employee;

use App\Domain\Employee\ValueObjects\Curp;
use App\Domain\Employee\ValueObjects\Rfc;
use App\Http\Rules\CurpRule;
use App\Http\Rules\RfcRule;
use App\Infrastructure\Persistence\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Reglas compartidas por alta y edición de empleados.
 * En la edición todas llevan "sometimes" (solo se validan si se envían).
 */
trait EmployeeRules
{
    /** Normaliza antes de validar: mayúsculas en CURP/RFC, minúsculas en correos, solo dígitos en teléfonos. */
    protected function prepareForValidation(): void
    {
        $normalize = [
            'first_name' => static fn (string $v): string => trim($v),
            'last_name' => static fn (string $v): string => trim($v),
            'position' => static fn (string $v): string => trim($v),
            'address' => static fn (string $v): string => trim($v),
            'emergency_contact_name' => static fn (string $v): string => trim($v),
            'curp' => static fn (string $v): string => mb_strtoupper(trim($v)),
            'rfc' => static fn (string $v): string => mb_strtoupper(trim($v)),
            'personal_email' => static fn (string $v): ?string => trim($v) === '' ? null : mb_strtolower(trim($v)),
            'institutional_email' => static fn (string $v): string => mb_strtolower(trim($v)),
            'phone' => static fn (string $v): string => preg_replace('/\D/', '', $v) ?? $v,
            'emergency_contact_phone' => static fn (string $v): string => preg_replace('/\D/', '', $v) ?? $v,
        ];

        $this->merge(collect($normalize)
            ->filter(fn ($fn, string $field): bool => is_string($this->input($field)))
            ->map(fn ($fn, string $field) => $fn($this->input($field)))
            ->all());
    }

    /** @return array<string, mixed> */
    protected function employeeRules(?Employee $employee = null): array
    {
        $required = $employee === null ? 'required' : 'sometimes';

        return [
            /**
             * @example Carlos
             */
            'first_name' => [$required, 'string', 'max:80'],
            /**
             * Apellido paterno y materno.
             *
             * @example Gómez Martínez
             */
            'last_name' => [$required, 'string', 'max:120'],
            /**
             * 18 caracteres; se valida formato, fecha y dígito verificador.
             *
             * @example GOMC900115HDFRRL01
             */
            'curp' => [$required, 'string', 'size:18', new CurpRule, Rule::unique('employees', 'curp')->ignore($employee)],
            /**
             * Persona física, 13 caracteres.
             *
             * @example GOMC900115RL9
             */
            'rfc' => [$required, 'string', 'size:13', new RfcRule, Rule::unique('employees', 'rfc')->ignore($employee)],
            /**
             * Formato AAAA-MM-DD. Debe coincidir con la CURP y el RFC.
             *
             * @example 1990-01-15
             */
            'birth_date' => [$required, 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            /**
             * @example Analista
             */
            'position' => [$required, 'string', 'max:120'],
            'address' => [$required, 'string', 'max:500'],
            'personal_email' => ['sometimes', 'nullable', 'email', 'max:255'],
            /**
             * @example carlos.gomez@empresa.com
             */
            'institutional_email' => [$required, 'email', 'max:255', Rule::unique('employees', 'institutional_email')->ignore($employee)],
            /**
             * 10 dígitos (se ignoran espacios y guiones).
             *
             * @example 5512345678
             */
            'phone' => [$required, 'string', 'regex:/^\d{10}$/'],
            'emergency_contact_name' => [$required, 'string', 'max:150'],
            /**
             * 10 dígitos.
             *
             * @example 5587654321
             */
            'emergency_contact_phone' => [$required, 'string', 'regex:/^\d{10}$/'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => 'El número telefónico debe tener 10 dígitos.',
            'emergency_contact_phone.regex' => 'El teléfono del contacto de emergencia debe tener 10 dígitos.',
            'birth_date.before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'birth_date.after' => 'La fecha de nacimiento no es válida.',
        ];
    }

    /**
     * Reglas que cruzan varios campos: la fecha de nacimiento debe coincidir con
     * la que llevan la CURP y el RFC. En la edición se completan con los valores actuales.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->hasAny(['curp', 'rfc', 'birth_date'])) {
                return;
            }

            $employee = $this->route('employee');
            $current = $employee instanceof Employee ? $employee : null;

            $curp = (string) $this->input('curp', $current?->curp);
            $rfc = (string) $this->input('rfc', $current?->rfc);
            $birthDate = $this->input('birth_date', $current?->birth_date->toDateString());

            if ($birthDate === null || $curp === '' || $rfc === '') {
                return;
            }

            $date = CarbonImmutable::parse($birthDate);

            if (! Curp::from($curp)->birthDate()->isSameDay($date)) {
                $validator->errors()->add('birth_date', 'La fecha de nacimiento no coincide con la CURP.');
            }

            if (! Rfc::from($rfc)->matchesBirthDate($date)) {
                $validator->errors()->add('rfc', 'El RFC no corresponde a la fecha de nacimiento.');
            }
        }];
    }
}
