<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Module\UseCases\CreateModuleUseCase;
use App\Application\Module\UseCases\DeleteModuleUseCase;
use App\Application\Module\UseCases\ExportModulesUseCase;
use App\Application\Module\UseCases\GetModuleTreeUseCase;
use App\Application\Module\UseCases\ListModulesUseCase;
use App\Application\Module\UseCases\ToggleModuleStatusUseCase;
use App\Application\Module\UseCases\UpdateModuleUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Module\StoreModuleRequest;
use App\Http\Requests\Api\V1\Module\UpdateModuleRequest;
use App\Http\Requests\Api\V1\Shared\ExportRequest;
use App\Http\Requests\Api\V1\Shared\UpdateStatusRequest;
use App\Http\Resources\V1\ModuleResource;
use App\Infrastructure\Persistence\Models\Module;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

#[Group('Módulos', 'Definición del menú del sistema. Cada módulo genera 7 permisos. Permisos: modules.{...}', weight: 5)]
final class ModuleController extends Controller
{
    /**
     * Listar módulos.
     *
     * Lista plana paginada. Permiso: `modules.list`
     */
    #[QueryParameter('filter[search]', 'Busca en clave y nombre.', type: 'string')]
    #[QueryParameter('filter[parent_id]', 'Id del padre o "null" para raíces.', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', 'Campos: id, name, key, order, is_active, created_at.', type: 'string', example: 'order')]
    #[QueryParameter('page', type: 'int', example: 1)]
    #[QueryParameter('per_page', 'Máximo 100.', type: 'int', example: 15)]
    public function index(Request $request, ListModulesUseCase $useCase): AnonymousResourceCollection
    {
        return ModuleResource::collection($useCase->execute($this->perPage($request)))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Árbol de módulos.
     *
     * Estructura completa del menú (incluye inactivos salvo `only_active=1`). Permiso: `modules.list`
     *
     * @response array{success: true, message: string, data: list<array{id: int, parent_id: int|null, key: string, name: string, icon: string|null, route: string|null, order: int, is_active: bool, permissions: list<string>, children: list<array<string, mixed>>}>}
     */
    #[QueryParameter('only_active', type: 'bool', example: false)]
    public function tree(Request $request, GetModuleTreeUseCase $useCase): JsonResponse
    {
        return ApiResponse::success($useCase->execute($request->boolean('only_active')));
    }

    /**
     * Crear módulo.
     *
     * Genera automáticamente los permisos `{key}.list|view|create|update|delete|deactivate|export`.
     * Permiso: `modules.create`
     */
    public function store(StoreModuleRequest $request, CreateModuleUseCase $useCase): ModuleResource
    {
        return ModuleResource::make($useCase->execute($request->toData()))->additional([
            'success' => true,
            'message' => 'Módulo creado correctamente.',
        ]);
    }

    /**
     * Ver módulo.
     *
     * Permiso: `modules.view`
     */
    public function show(Module $module): ModuleResource
    {
        return ModuleResource::make($module->load(['parent', 'permissions']))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Actualizar módulo.
     *
     * La `key` no se puede cambiar. Permiso: `modules.update`
     */
    public function update(UpdateModuleRequest $request, Module $module, UpdateModuleUseCase $useCase): ModuleResource
    {
        return ModuleResource::make($useCase->execute($module, $request->toData()))->additional([
            'success' => true,
            'message' => 'Módulo actualizado correctamente.',
        ]);
    }

    /**
     * Eliminar módulo.
     *
     * Elimina también sus permisos y asignaciones. No permite eliminar módulos con hijos.
     * Permiso: `modules.delete`
     */
    public function destroy(Module $module, DeleteModuleUseCase $useCase): JsonResponse
    {
        $useCase->execute($module);

        return ApiResponse::success(null, 'Módulo eliminado correctamente.');
    }

    /**
     * Activar / desactivar módulo.
     *
     * Permiso: `modules.deactivate`
     */
    public function updateStatus(UpdateStatusRequest $request, Module $module, ToggleModuleStatusUseCase $useCase): ModuleResource
    {
        $module = $useCase->execute($module, $request->isActive());

        return ModuleResource::make($module)->additional([
            'success' => true,
            'message' => $module->is_active ? 'Módulo activado.' : 'Módulo desactivado.',
        ]);
    }

    /**
     * Exportar módulos (Excel / PDF).
     *
     * Permiso: `modules.export`
     */
    #[QueryParameter('filter[search]', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', type: 'string')]
    public function export(ExportRequest $request, ExportModulesUseCase $useCase): Response
    {
        return $useCase->execute($request->exportFormat());
    }
}
