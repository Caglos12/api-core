<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Shared;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Matriz completa de permisos (reemplaza la actual).
 * Ej: {"permissions": [{"module_id": 3, "actions": ["list","view","create"]}]}
 */
final class SyncPermissionsRequest extends FormRequest
{
    use PermissionMatrixRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return $this->permissionMatrixRules();
    }
}
