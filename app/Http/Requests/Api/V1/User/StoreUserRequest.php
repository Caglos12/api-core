<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\User;

use App\Application\User\DTOs\CreateUserData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class StoreUserRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            /** Perfil del usuario: sus permisos se copian al usuario. */
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): CreateUserData
    {
        return CreateUserData::from($this->validated());
    }
}
