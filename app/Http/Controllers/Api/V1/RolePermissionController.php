<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Permission\UseCases\GetRolePermissionMatrixUseCase;
use App\Application\Role\UseCases\SyncRolePermissionsUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\SyncPermissionsRequest;
use App\Infrastructure\Persistence\Models\Role;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Permisos por perfil', 'Matriz módulo × acción de cada perfil.', weight: 4)]
final class RolePermissionController extends Controller
{
    /**
     * Matriz de permisos del perfil.
     *
     * Permiso: `roles.view`
     *
     * @response array{success: true, message: string, data: list<array{module_id: int, parent_id: int|null, depth: int, key: string, name: string, is_active: bool, actions: array{list: bool|null, view: bool|null, create: bool|null, update: bool|null, delete: bool|null, deactivate: bool|null, export: bool|null}}>}
     */
    public function show(Role $role, GetRolePermissionMatrixUseCase $useCase): JsonResponse
    {
        return ApiResponse::success($useCase->execute($role));
    }

    /**
     * Guardar permisos del perfil.
     *
     * Reemplaza la matriz del perfil y **actualiza a todos los usuarios que lo tienen**
     * (en segundo plano, cola `permissions`), conservando sus excepciones individuales.
     * Permiso: `roles.update`
     *
     * @response array{success: true, message: string, data: array{users_affected: int}}
     */
    public function update(SyncPermissionsRequest $request, Role $role, SyncRolePermissionsUseCase $useCase): JsonResponse
    {
        $affected = $useCase->execute($role, $request->permissionMatrix());

        return ApiResponse::success(
            ['users_affected' => $affected],
            'Permisos del perfil actualizados. Se están aplicando a sus usuarios.',
        );
    }
}
