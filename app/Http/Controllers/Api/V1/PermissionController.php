<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Domain\Permission\Enums\PermissionAction;
use App\Http\Controllers\Controller;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Permisos por perfil', weight: 4)]
final class PermissionController extends Controller
{
    /**
     * Catálogo de acciones.
     *
     * Las 7 acciones que tiene cada módulo (columnas de la matriz de permisos).
     *
     * @response array{success: true, message: string, data: list<array{value: 'list'|'view'|'create'|'update'|'delete'|'deactivate'|'export', label: string}>}
     */
    public function actions(): JsonResponse
    {
        return ApiResponse::success(array_map(
            static fn (PermissionAction $action): array => ['value' => $action->value, 'label' => $action->label()],
            PermissionAction::cases(),
        ));
    }
}
