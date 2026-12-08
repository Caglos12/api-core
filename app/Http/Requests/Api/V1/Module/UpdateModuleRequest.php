<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Module;

use App\Application\Module\DTOs\UpdateModuleData;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateModuleRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** No se permite: la key define los nombres de los permisos. */
            'key' => ['prohibited'],
            'name' => ['sometimes', 'string', 'max:120'],
            'parent_id' => ['sometimes', 'nullable', 'integer', Rule::exists('modules', 'id')],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:80'],
            'route' => ['sometimes', 'nullable', 'string', 'max:180'],
            'order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }

    public function toData(): UpdateModuleData
    {
        return UpdateModuleData::from($this->validated());
    }
}
