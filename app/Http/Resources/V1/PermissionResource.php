<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Infrastructure\Persistence\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Permission */
final class PermissionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'module_id' => $this->module_id,
            'action' => $this->action?->value,
            'action_label' => $this->action?->label(),
        ];
    }
}
