<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Employee;

use App\Application\Employee\DTOs\UpdateEmployeeData;
use App\Infrastructure\Persistence\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateEmployeeRequest extends FormRequest
{
    use EmployeeRules;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Employee $employee */
        $employee = $this->route('employee');

        return $this->employeeRules($employee);
    }

    public function toData(): UpdateEmployeeData
    {
        return UpdateEmployeeData::from($this->validated());
    }
}
