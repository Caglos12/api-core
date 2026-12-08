<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Application\Module\DTOs\UpdateModuleData;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Module\Exceptions\InvalidModuleParentException;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Module;
use Spatie\LaravelData\Optional;

final readonly class UpdateModuleUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private PermissionSynchronizerInterface $permissions,
    ) {}

    public function execute(Module $module, UpdateModuleData $data): Module
    {
        if (! $data->parentId instanceof Optional && $data->parentId !== null) {
            if ($data->parentId === $module->id || in_array($data->parentId, $this->modules->descendantIds($module), true)) {
                throw new InvalidModuleParentException;
            }
        }

        $this->modules->update($module, $data->attributes());
        $this->permissions->flushCaches();

        return $this->modules->findById($module->id);
    }
}
