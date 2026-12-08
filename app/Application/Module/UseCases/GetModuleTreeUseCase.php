<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Application\Module\Support\ModuleTreeBuilder;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Permission\Enums\PermissionAction;

/** Árbol completo del menú (administración), incluyendo módulos inactivos. */
final readonly class GetModuleTreeUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private ModuleTreeBuilder $tree,
    ) {}

    /** @return array<int, array<string, mixed>> */
    public function execute(bool $onlyActive = false): array
    {
        return $this->tree->build(
            $this->modules->allOrdered($onlyActive),
            static fn (): array => PermissionAction::values(),
        );
    }
}
