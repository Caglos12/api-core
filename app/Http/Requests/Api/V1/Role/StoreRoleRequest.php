<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Role;

use App\Application\Role\DTOs\CreateRoleData;
use App\Http\Requests\Api\V1\Shared\PermissionMatrixRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRoleRequest extends FormRequest
{
    use PermissionMatrixRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** Clave única (slug). @example supervisor */
            'name' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', Rule::unique('roles', 'name')],
            /** @example Supervisor */
            'display_name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
            ...$this->permissionMatrixRules(required: false),
        ];
    }

    public function toData(): CreateRoleData
    {
        return CreateRoleData::from($this->validated());
    }
}
