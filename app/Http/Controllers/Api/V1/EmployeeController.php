<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Employee\UseCases\CreateEmployeeUseCase;
use App\Application\Employee\UseCases\DeleteEmployeeUseCase;
use App\Application\Employee\UseCases\ExportEmployeesUseCase;
use App\Application\Employee\UseCases\ListEmployeesUseCase;
use App\Application\Employee\UseCases\ToggleEmployeeStatusUseCase;
use App\Application\Employee\UseCases\UpdateEmployeeUseCase;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Employee\StoreEmployeeRequest;
use App\Http\Requests\Api\V1\Employee\UpdateEmployeeRequest;
use App\Http\Requests\Api\V1\Shared\ExportRequest;
use App\Http\Requests\Api\V1\Shared\UpdateStatusRequest;
use App\Http\Resources\V1\EmployeeResource;
use App\Infrastructure\Persistence\Models\Employee;
use App\Support\Http\ApiResponse;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\QueryParameter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

#[Group('Empleados', 'CRUD de empleados. Permisos: employees.{list|view|create|update|delete|deactivate|export}', weight: 5)]
final class EmployeeController extends Controller
{
    /**
     * Listar empleados.
     *
     * Permiso: `employees.list`
     */
    #[QueryParameter('filter[search]', 'Busca en nombre, apellidos, CURP, RFC y correo institucional.', type: 'string')]
    #[QueryParameter('filter[position]', 'Puesto (coincidencia parcial).', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', 'Campos: id, full_name, first_name, last_name, position, birth_date, is_active, created_at. Prefijo "-" = descendente.', type: 'string', example: 'full_name')]
    #[QueryParameter('page', type: 'int', example: 1)]
    #[QueryParameter('per_page', 'Máximo 100.', type: 'int', example: 15)]
    public function index(Request $request, ListEmployeesUseCase $useCase): AnonymousResourceCollection
    {
        return EmployeeResource::collection($useCase->execute($this->perPage($request)))->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Registrar empleado.
     *
     * La CURP y el RFC se guardan en mayúsculas y deben coincidir con la fecha de nacimiento.
     * Permiso: `employees.create`
     */
    public function store(StoreEmployeeRequest $request, CreateEmployeeUseCase $useCase): EmployeeResource
    {
        return EmployeeResource::make($useCase->execute($request->toData()))->additional([
            'success' => true,
            'message' => 'Empleado registrado correctamente.',
        ]);
    }

    /**
     * Ver empleado.
     *
     * Permiso: `employees.view`
     */
    public function show(Employee $employee): EmployeeResource
    {
        return EmployeeResource::make($employee)->additional([
            'success' => true,
            'message' => 'OK',
        ]);
    }

    /**
     * Actualizar empleado.
     *
     * Actualización parcial: solo se modifican los campos enviados. Permiso: `employees.update`
     */
    public function update(UpdateEmployeeRequest $request, Employee $employee, UpdateEmployeeUseCase $useCase): EmployeeResource
    {
        return EmployeeResource::make($useCase->execute($employee, $request->toData()))->additional([
            'success' => true,
            'message' => 'Empleado actualizado correctamente.',
        ]);
    }

    /**
     * Eliminar empleado.
     *
     * Baja definitiva; la bitácora conserva sus datos. Permiso: `employees.delete`
     */
    public function destroy(Employee $employee, DeleteEmployeeUseCase $useCase): JsonResponse
    {
        $useCase->execute($employee);

        return ApiResponse::success(null, 'Empleado eliminado correctamente.');
    }

    /**
     * Activar / desactivar empleado.
     *
     * Permiso: `employees.deactivate`
     */
    public function updateStatus(UpdateStatusRequest $request, Employee $employee, ToggleEmployeeStatusUseCase $useCase): EmployeeResource
    {
        $employee = $useCase->execute($employee, $request->isActive());

        return EmployeeResource::make($employee)->additional([
            'success' => true,
            'message' => $employee->is_active ? 'Empleado activado.' : 'Empleado desactivado.',
        ]);
    }

    /**
     * Exportar empleados (Excel / PDF).
     *
     * Aplica los mismos filtros y orden que el listado. Permiso: `employees.export`
     */
    #[QueryParameter('filter[search]', type: 'string')]
    #[QueryParameter('filter[position]', type: 'string')]
    #[QueryParameter('filter[is_active]', type: 'bool')]
    #[QueryParameter('sort', type: 'string')]
    public function export(ExportRequest $request, ExportEmployeesUseCase $useCase): Response
    {
        return $useCase->execute($request->exportFormat());
    }
}
