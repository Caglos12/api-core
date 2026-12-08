<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Role\UseCases\CreateRoleUseCase;
use App\Application\Role\UseCases\DeleteRoleUseCase;
use App\Application\Role\UseCases\ExportRolesUseCase;
use App\Application\Role\UseCases\ListRolesUseCase;
use App\Application\Role\UseCases\ToggleRoleStatusUseCase;
use App\Application\Role\UseCases\UpdateRoleUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Role\StoreRoleRequest;
use App\Http\Requests\Api\V1\Role\UpdateRoleRequest;
use App\Http\Requests\Api\V1\Shared\ExportRequest;
use App\Http\Requests\Api\V1\Shared\UpdateStatusRequest;
use App\Http\Resources\V1\RoleResource;
use App\Infrastructure\Persistence\Models\Role;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

#[Group('Perfiles', 'CRUD de perfiles (roles). Permisos: roles.{list|view|create|update|delete|deactivate|export}', weight: 3)]
final class RoleController extends Controller
{
    /**
     * Listar perfiles.
     *
     * Permiso: `roles.list`
     */
    #[QueryParameter('filter[search]', 'Busca en clave y nombre.', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', 'Campos: id, name, display_name, is_active, created_at, users_count.', type: 'string', example: 'display_name')]
    #[QueryParameter('page', type: 'int', example: 1)]
    #[QueryParameter('per_page', 'Máximo 100.', type: 'int', example: 15)]
    public function index(Request $request, ListRolesUseCase $useCase): AnonymousResourceCollection
    {
        return RoleResource::collection($useCase->execute($this->perPage($request)))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Crear perfil.
     *
     * Opcionalmente puede recibir su matriz de permisos. Permiso: `roles.create`
     */
    public function store(StoreRoleRequest $request, CreateRoleUseCase $useCase): RoleResource
    {
        return RoleResource::make($useCase->execute($request->toData()))->additional([
            'success' => true,
            'message' => 'Perfil creado correctamente.',
        ]);
    }

    /**
     * Ver perfil.
     *
     * Permiso: `roles.view`
     */
    public function show(Role $role): RoleResource
    {
        return RoleResource::make($role->load('permissions')->loadCount('users'))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Actualizar perfil.
     *
     * Permiso: `roles.update`
     */
    public function update(UpdateRoleRequest $request, Role $role, UpdateRoleUseCase $useCase): RoleResource
    {
        return RoleResource::make($useCase->execute($role, $request->toData()))->additional([
            'success' => true,
            'message' => 'Perfil actualizado correctamente.',
        ]);
    }

    /**
     * Eliminar perfil.
     *
     * Solo si no tiene usuarios asignados. Permiso: `roles.delete`
     */
    public function destroy(Role $role, DeleteRoleUseCase $useCase): JsonResponse
    {
        $useCase->execute($role);

        return ApiResponse::success(null, 'Perfil eliminado correctamente.');
    }

    /**
     * Activar / desactivar perfil.
     *
     * Un perfil inactivo deja de otorgar sus permisos (se recalcula a sus usuarios en cola).
     * Permiso: `roles.deactivate`
     */
    public function updateStatus(UpdateStatusRequest $request, Role $role, ToggleRoleStatusUseCase $useCase): RoleResource
    {
        $role = $useCase->execute($role, $request->isActive());

        return RoleResource::make($role)->additional([
            'success' => true,
            'message' => $role->is_active ? 'Perfil activado.' : 'Perfil desactivado.',
        ]);
    }

    /**
     * Exportar perfiles (Excel / PDF).
     *
     * Permiso: `roles.export`
     */
    #[QueryParameter('filter[search]', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', type: 'string')]
    public function export(ExportRequest $request, ExportRolesUseCase $useCase): Response
    {
        return $useCase->execute($request->exportFormat());
    }
}
