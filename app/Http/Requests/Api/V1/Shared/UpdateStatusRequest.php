<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Shared;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateStatusRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** true = activar, false = desactivar */
            'is_active' => ['required', 'boolean'],
        ];
    }

    public function isActive(): bool
    {
        return $this->boolean('is_active');
    }
}
