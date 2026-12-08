<?php

declare(strict_types=1);

namespace App\Application\Permission\DTOs;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Una fila de la matriz de permisos: módulo + acciones permitidas.
 * Ej: {"module_id": 3, "actions": ["list", "view", "export"]}
 */
#[MapName(SnakeCaseMapper::class)]
final class ModulePermissionData extends Data
{
    /**
     * @param  list<string>  $actions  valores de PermissionAction
     */
    public function __construct(
        public int $moduleId,
        public array $actions = [],
    ) {}
}
