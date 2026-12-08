<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Auth\UseCases\GetProfileUseCase;
use App\Application\Auth\UseCases\GetUserMenuUseCase;
use App\Application\Auth\UseCases\LoginUseCase;
use App\Application\Auth\UseCases\LogoutUseCase;
use App\Application\Auth\UseCases\RefreshTokenUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Resources\V1\AuthTokenResource;
use App\Http\Resources\V1\UserResource;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Autenticación', 'Login, refresh token, logout y perfil del usuario autenticado.', weight: 0)]
final class AuthController extends Controller
{
    /**
     * Iniciar sesión.
     *
     * Devuelve un access token (corta vida) y un refresh token (larga vida).
     * Use el access token en `Authorization: Bearer {token}`.
     *
     * @unauthenticated
     */
    public function login(LoginRequest $request, LoginUseCase $useCase): AuthTokenResource
    {
        $result = $useCase->execute($request->toData(), $request->ip());

        $result->user->load(['roles', 'permissions']);

        return AuthTokenResource::make($result)->additional([
            'success' => true,
            'message' => 'Sesión iniciada correctamente.',
        ]);
    }

    /**
     * Renovar tokens.
     *
     * Envíe el **refresh token** en `Authorization: Bearer {refresh_token}`.
     * El par anterior queda revocado (rotación) y se devuelve uno nuevo.
     */
    public function refresh(Request $request, RefreshTokenUseCase $useCase): AuthTokenResource
    {
        $result = $useCase->execute($request->user()?->currentAccessToken());

        return AuthTokenResource::make($result)->additional([
            'success' => true,
            'message' => 'Tokens renovados.',
        ]);
    }

    /**
     * Cerrar sesión.
     *
     * Revoca el access token actual y su refresh token.
     */
    public function logout(Request $request, LogoutUseCase $useCase): JsonResponse
    {
        $user = $request->user();
        $useCase->execute($user, $user->currentAccessToken());

        return ApiResponse::success(null, 'Sesión cerrada.');
    }

    /**
     * Cerrar todas las sesiones.
     *
     * Revoca todos los tokens del usuario en todos sus dispositivos.
     */
    public function logoutAll(Request $request, LogoutUseCase $useCase): JsonResponse
    {
        $user = $request->user();
        $useCase->execute($user, $user->currentAccessToken(), everywhere: true);

        return ApiResponse::success(null, 'Todas las sesiones fueron cerradas.');
    }

    /**
     * Perfil del usuario autenticado.
     *
     * Incluye su perfil (rol) y la lista de permisos efectivos.
     */
    public function me(Request $request, GetProfileUseCase $useCase): UserResource
    {
        return UserResource::make($useCase->execute($request->user()))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Menú del usuario.
     *
     * Árbol de módulos activos visibles para el usuario (permiso `list`), con las
     * acciones permitidas en cada módulo para mostrar/ocultar botones en el front.
     *
     * @response array{success: true, message: string, data: list<array{id: int, parent_id: int|null, key: string, name: string, icon: string|null, route: string|null, order: int, is_active: bool, permissions: list<'list'|'view'|'create'|'update'|'delete'|'deactivate'|'export'>, children: list<array<string, mixed>>}>}
     */
    public function menu(Request $request, GetUserMenuUseCase $useCase): JsonResponse
    {
        return ApiResponse::success($useCase->execute($request->user()));
    }
}
