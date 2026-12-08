<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Permission\UseCases\GetUserPermissionMatrixUseCase;
use App\Application\User\UseCases\ResetUserPermissionsUseCase;
use App\Application\User\UseCases\SyncUserPermissionsUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\SyncPermissionsRequest;
use App\Infrastructure\Persistence\Models\User;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Permisos por usuario', 'Excepciones de permisos de un usuario respecto a su perfil.', weight: 2)]
final class UserPermissionController extends Controller
{
    /**
     * Matriz de permisos del usuario.
     *
     * Por módulo y acción: `allowed` (efectivo), `inherited` (viene del perfil) y
     * `override` (`grant`/`revoke`/null). Una acción `null` indica que el permiso no existe.
     * Permiso: `users.view`
     *
     * @response array{success: true, message: string, data: list<array{module_id: int, parent_id: int|null, depth: int, key: string, name: string, is_active: bool, actions: array{list: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, view: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, create: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, update: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, delete: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, deactivate: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null, export: array{allowed: bool, inherited: bool, override: 'grant'|'revoke'|null}|null}}>}
     */
    public function show(User $user, GetUserPermissionMatrixUseCase $useCase): JsonResponse
    {
        return ApiResponse::success($useCase->execute($user));
    }

    /**
     * Guardar permisos del usuario.
     *
     * Envíe la matriz COMPLETA deseada. Se guardan solo las diferencias contra su perfil,
     * de modo que si el perfil cambia el usuario recibe esos cambios y conserva sus excepciones.
     * Permiso: `users.update`
     *
     * @response array{success: true, message: string, data: array{grants: int, revokes: int}}
     */
    public function update(SyncPermissionsRequest $request, User $user, SyncUserPermissionsUseCase $useCase): JsonResponse
    {
        return ApiResponse::success(
            $useCase->execute($user, $request->permissionMatrix()),
            'Permisos del usuario actualizados.',
        );
    }

    /**
     * Restablecer permisos al perfil.
     *
     * Elimina todas las excepciones: el usuario queda con exactamente los permisos de su perfil.
     * Permiso: `users.update`
     */
    public function destroy(User $user, ResetUserPermissionsUseCase $useCase): JsonResponse
    {
        $useCase->execute($user);

        return ApiResponse::success(null, 'Permisos restablecidos a los del perfil.');
    }
}
