<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Module;

use App\Application\Module\DTOs\CreateModuleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreModuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** Prefijo de permisos, inmutable. Genera "{key}.list", "{key}.create", etc. @example inventory */
            'key' => ['required', 'string', 'max:60', 'regex:/^[a-z][a-z0-9]*(?:[-_][a-z0-9]+)*$/', Rule::unique('modules', 'key')],
            /** @example Inventario */
            'name' => ['required', 'string', 'max:120'],
            /** Módulo padre (null = raíz del menú). */
            'parent_id' => ['nullable', 'integer', Rule::exists('modules', 'id')],
            'description' => ['nullable', 'string', 'max:255'],
            /** @example pi pi-box */
            'icon' => ['nullable', 'string', 'max:80'],
            /** Ruta del front. @example /inventario */
            'route' => ['nullable', 'string', 'max:180'],
            'order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): CreateModuleData
    {
        return CreateModuleData::from($this->validated());
    }
}
