<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Module\Exceptions\ModuleHasChildrenException;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Support\Facades\DB;

/**
 * Elimina el módulo. Por llaves foráneas en cascada se eliminan también sus permisos
 * y las asignaciones de esos permisos a perfiles y usuarios.
 */
final readonly class DeleteModuleUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(Module $module): void
    {
        if ($this->modules->hasChildren($module)) {
            throw new ModuleHasChildrenException;
        }

        DB::transaction(fn () => $this->modules->delete($module));

        $this->permissions->flushCaches();
    }
}
