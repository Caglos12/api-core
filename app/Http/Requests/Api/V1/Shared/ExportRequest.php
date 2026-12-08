<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Shared;

use App\Domain\Shared\Enums\ExportFormat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ExportRequest extends FormRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            /** Formato del archivo. Por defecto xlsx. */
            'format' => ['sometimes', Rule::enum(ExportFormat::class)],
        ];
    }

    public function exportFormat(): ExportFormat
    {
        return ExportFormat::tryFrom((string) $this->validated('format', 'xlsx')) ?? ExportFormat::Xlsx;
    }
}
