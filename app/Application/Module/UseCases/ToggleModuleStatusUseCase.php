<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Module;

/** Un módulo inactivo (y sus hijos) deja de aparecer en el menú. */
final readonly class ToggleModuleStatusUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(Module $module, bool $isActive): Module
    {
        $this->modules->update($module, ['is_active' => $isActive]);
        $this->permissions->flushCaches();

        return $this->modules->findById($module->id);
    }
}
