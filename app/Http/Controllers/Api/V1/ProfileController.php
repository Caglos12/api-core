<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Auth\UseCases\GetProfileUseCase;
use App\Application\Profile\UseCases\ChangePasswordUseCase;
use App\Application\Profile\UseCases\UpdateProfileUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Profile\ChangePasswordRequest;
use App\Http\Requests\Api\V1\Profile\UpdateProfileRequest;
use App\Http\Resources\V1\UserResource;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Cualquier usuario autenticado puede ver y editar su propia cuenta:
 * no requiere permisos de módulo.
 */
#[Group('Mi perfil', 'Datos de la cuenta del usuario autenticado y cambio de contraseña.', weight: 1)]
final class ProfileController extends Controller
{
    /**
     * Ver mi perfil.
     *
     * Incluye el perfil (rol) asignado y los permisos efectivos.
     */
    public function show(Request $request, GetProfileUseCase $useCase): UserResource
    {
        return UserResource::make($useCase->execute($request->user()))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Actualizar mi perfil.
     *
     * Cambia el nombre y el correo. El perfil (rol) y el estado solo los cambia un administrador.
     */
    public function update(UpdateProfileRequest $request, UpdateProfileUseCase $useCase): UserResource
    {
        return UserResource::make($useCase->execute($request->user(), $request->toData()))->additional([
            'success' => true,
            'message' => 'Perfil actualizado correctamente.',
        ]);
    }

    /**
     * Cambiar mi contraseña.
     *
     * Requiere la contraseña actual. Al cambiarla se cierran las demás sesiones
     * del usuario; la sesión actual sigue activa.
     *
     * @response array{success: true, message: string, data: null}
     */
    public function password(ChangePasswordRequest $request, ChangePasswordUseCase $useCase): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        $useCase->execute(
            $request->user(),
            $request->newPassword(),
            $token instanceof PersonalAccessToken ? $token : null,
        );

        return ApiResponse::success(null, 'Contraseña actualizada. Se cerraron tus otras sesiones.');
    }
}
