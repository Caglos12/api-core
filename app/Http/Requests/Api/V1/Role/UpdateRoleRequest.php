<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Role;

use App\Application\Role\DTOs\UpdateRoleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateRoleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => [
                'sometimes',
                'string',
                'max:60',
                'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('roles', 'name')->ignore($this->route('role')),
            ],
            'display_name' => ['sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }

    public function toData(): UpdateRoleData
    {
        return UpdateRoleData::from($this->validated());
    }
}
