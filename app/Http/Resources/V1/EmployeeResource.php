<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Infrastructure\Persistence\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Employee */
final class EmployeeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            /** Nombre y apellidos. */
            'full_name' => $this->full_name,
            'curp' => $this->curp,
            'rfc' => $this->rfc,
            /** AAAA-MM-DD */
            'birth_date' => $this->birth_date->toDateString(),
            /** Edad calculada a hoy. */
            'age' => $this->age,
            'position' => $this->position,
            'address' => $this->address,
            'personal_email' => $this->personal_email,
            'institutional_email' => $this->institutional_email,
            'phone' => $this->phone,
            'emergency_contact_name' => $this->emergency_contact_name,
            'emergency_contact_phone' => $this->emergency_contact_phone,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
