<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\User\UseCases\CreateUserUseCase;
use App\Application\User\UseCases\DeleteUserUseCase;
use App\Application\User\UseCases\ExportUsersUseCase;
use App\Application\User\UseCases\ListUsersUseCase;
use App\Application\User\UseCases\ToggleUserStatusUseCase;
use App\Application\User\UseCases\UpdateUserUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Shared\ExportRequest;
use App\Http\Requests\Api\V1\Shared\UpdateStatusRequest;
use App\Http\Requests\Api\V1\User\StoreUserRequest;
use App\Http\Requests\Api\V1\User\UpdateUserRequest;
use App\Http\Resources\V1\UserResource;
use App\Infrastructure\Persistence\Models\User;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

#[Group('Usuarios', 'CRUD de usuarios. Permisos: users.{list|view|create|update|delete|deactivate|export}', weight: 1)]
final class UserController extends Controller
{
    /**
     * Listar usuarios.
     *
     * Permiso: `users.list`
     */
    #[QueryParameter('filter[search]', 'Busca en nombre y correo.', type: 'string')]
    #[QueryParameter('filter[name]', 'Coincidencia parcial por nombre.', type: 'string')]
    #[QueryParameter('filter[email]', 'Coincidencia parcial por correo.', type: 'string')]
    #[QueryParameter('filter[is_active]', 'Estado exacto (1/0).', type: 'bool')]
    #[QueryParameter('filter[role_id]', 'Id(s) de perfil separados por coma.', type: 'string', example: '1,2')]
    #[QueryParameter('sort', 'Campos: id, name, email, is_active, last_login_at, created_at. Prefijo "-" = descendente.', type: 'string', example: '-created_at')]
    #[QueryParameter('page', type: 'int', example: 1)]
    #[QueryParameter('per_page', 'Máximo 100.', type: 'int', example: 15)]
    public function index(Request $request, ListUsersUseCase $useCase): AnonymousResourceCollection
    {
        return UserResource::collection($useCase->execute($this->perPage($request)))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Crear usuario.
     *
     * El usuario recibe los permisos de su perfil (`role_id`). Permiso: `users.create`
     */
    public function store(StoreUserRequest $request, CreateUserUseCase $useCase): UserResource
    {
        return UserResource::make($useCase->execute($request->toData()))->additional([
            'success' => true,
            'message' => 'Usuario creado correctamente.',
        ]);
    }

    /**
     * Ver usuario.
     *
     * Permiso: `users.view`
     */
    public function show(User $user): UserResource
    {
        return UserResource::make($user->load(['roles', 'permissions']))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Actualizar usuario.
     *
     * Actualización parcial. Si cambia `role_id` se descartan sus excepciones de permisos.
     * Permiso: `users.update`
     */
    public function update(UpdateUserRequest $request, User $user, UpdateUserUseCase $useCase): UserResource
    {
        return UserResource::make($useCase->execute($user, $request->toData()))->additional([
            'success' => true,
            'message' => 'Usuario actualizado correctamente.',
        ]);
    }

    /**
     * Eliminar usuario.
     *
     * Borrado lógico; revoca todas sus sesiones. Permiso: `users.delete`
     */
    public function destroy(Request $request, User $user, DeleteUserUseCase $useCase): JsonResponse
    {
        $useCase->execute($user, $request->user());

        return ApiResponse::success(null, 'Usuario eliminado correctamente.');
    }

    /**
     * Activar / desactivar usuario.
     *
     * Al desactivar se revocan todas sus sesiones. Permiso: `users.deactivate`
     */
    public function updateStatus(UpdateStatusRequest $request, User $user, ToggleUserStatusUseCase $useCase): UserResource
    {
        $user = $useCase->execute($user, $request->isActive(), $request->user());

        return UserResource::make($user)->additional([
            'success' => true,
            'message' => $user->is_active ? 'Usuario activado.' : 'Usuario desactivado.',
        ]);
    }

    /**
     * Exportar usuarios (Excel / PDF).
     *
     * Acepta los mismos `filter[...]` y `sort` del listado. Permiso: `users.export`
     */
    #[QueryParameter('filter[search]', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('filter[role_id]', type: 'string')]
    #[QueryParameter('sort', type: 'string')]
    public function export(ExportRequest $request, ExportUsersUseCase $useCase): Response
    {
        return $useCase->execute($request->exportFormat());
    }
}
