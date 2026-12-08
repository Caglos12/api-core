<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Profile;

use App\Application\Profile\DTOs\UpdateProfileData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'email' => is_string($this->input('email')) ? mb_strtolower(trim($this->input('email'))) : $this->input('email'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /**
             * @example Carlos Juárez
             */
            'name' => ['required', 'string', 'min:3', 'max:120'],
            /**
             * @example carlos@example.com
             */
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
        ];
    }

    public function toData(): UpdateProfileData
    {
        return UpdateProfileData::from($this->validated());
    }
}
