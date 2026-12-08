<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\User;

use App\Application\User\DTOs\UpdateUserData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

final class UpdateUserRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:120'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => ['sometimes', 'string', Password::min(8)->letters()->numbers()],
            /** Cambiar de perfil descarta las excepciones de permisos del usuario. */
            'role_id' => ['sometimes', 'integer', Rule::exists('roles', 'id')],
        ];
    }

    public function toData(): UpdateUserData
    {
        return UpdateUserData::from($this->validated());
    }
}
