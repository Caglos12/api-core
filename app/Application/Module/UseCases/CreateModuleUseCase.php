<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Application\Module\DTOs\CreateModuleData;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Module;
use Illuminate\Support\Facades\DB;

/** Crea el módulo y sus 7 permisos (list, view, create, update, delete, deactivate, export). */
final readonly class CreateModuleUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(CreateModuleData $data): Module
    {
        $module = DB::transaction(function () use ($data): Module {
            $module = $this->modules->create($data->attributes());
            $this->permissions->generateModulePermissions($module);

            return $module;
        });

        return $module->load(['parent', 'permissions']);
    }
}
