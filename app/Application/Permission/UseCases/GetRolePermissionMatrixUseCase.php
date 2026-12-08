<?php

declare(strict_types=1);

namespace App\Application\Permission\UseCases;

use App\Application\Permission\Support\PermissionMatrixBuilder;
use App\Infrastructure\Persistence\Models\Role;
use Illuminate\Support\Facades\DB;

/** Matriz del perfil: cada acción es true/false. */
final readonly class GetRolePermissionMatrixUseCase
{
    public function __construct(private PermissionMatrixBuilder $builder) {}

    /** @return list<array<string, mixed>> */
    public function execute(Role $role): array
    {
        $granted = DB::table(config('permission.table_names.role_has_permissions'))
            ->where('role_id', $role->id)
            ->pluck('permission_id')
            ->map(static fn ($id): int => (int) $id)
            ->flip();

        return $this->builder->build(static fn (int $id): bool => $granted->has($id));
    }
}
