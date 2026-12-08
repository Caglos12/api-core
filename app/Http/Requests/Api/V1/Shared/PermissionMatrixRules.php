<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Shared;

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Domain\Permission\Enums\PermissionAction;
use Illuminate\Validation\Rule;

trait PermissionMatrixRules
{
    /** @return array<string, mixed> */
    protected function permissionMatrixRules(bool $required = true): array
    {
        return [
            'permissions' => [$required ? 'present' : 'sometimes', 'array'],
            'permissions.*.module_id' => ['required', 'integer', 'distinct', Rule::exists('modules', 'id')],
            'permissions.*.actions' => ['present', 'array'],
            'permissions.*.actions.*' => ['string', Rule::enum(PermissionAction::class)],
        ];
    }

    /** @return array<int, ModulePermissionData> */
    public function permissionMatrix(): array
    {
        /** @var array<int, ModulePermissionData> */
        return ModulePermissionData::collect($this->validated('permissions', []));
    }
}
