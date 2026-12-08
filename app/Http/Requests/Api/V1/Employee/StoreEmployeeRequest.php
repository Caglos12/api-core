<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Employee;

use App\Application\Employee\DTOs\CreateEmployeeData;
use Illuminate\Foundation\Http\FormRequest;

final class StoreEmployeeRequest extends FormRequest
{
    use EmployeeRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...$this->employeeRules(),
            /** Por defecto activo. */
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function toData(): CreateEmployeeData
    {
        return CreateEmployeeData::from($this->validated());
    }
}
