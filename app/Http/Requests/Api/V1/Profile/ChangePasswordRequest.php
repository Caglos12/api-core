<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Profile;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

final class ChangePasswordRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** Contraseña actual del usuario. */
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            /** Mínimo 8 caracteres, con letras y números. Debe ser distinta de la actual. */
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
            /** Repetición de la nueva contraseña. */
            'password_confirmation' => ['required', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'current_password' => 'contraseña actual',
            'password' => 'nueva contraseña',
            'password_confirmation' => 'confirmación de contraseña',
        ];
    }

    public function newPassword(): string
    {
        return (string) $this->validated('password');
    }
}
