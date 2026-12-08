<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Auth;

use App\Application\Auth\DTOs\LoginData;
use Illuminate\Foundation\Http\FormRequest;

final class LoginRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** @example admin@admin.com */
            'email' => ['required', 'email', 'max:255'],
            /** @example Admin123* */
            'password' => ['required', 'string'],
            /** Nombre del dispositivo/cliente que inicia sesión. @example web-chrome */
            'device_name' => ['sometimes', 'string', 'max:100'],
        ];
    }

    public function toData(): LoginData
    {
        return LoginData::from($this->validated());
    }
}
