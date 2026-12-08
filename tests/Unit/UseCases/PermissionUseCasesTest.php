<?php

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Application\Permission\UseCases\GetRolePermissionMatrixUseCase;
use App\Application\Permission\UseCases\GetUserPermissionMatrixUseCase;
use App\Application\User\UseCases\SyncUserPermissionsUseCase;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;

beforeEach(fn () => seedSystem());

it('GetRolePermissionMatrixUseCase marca las acciones del perfil', function () {
    $role = roleWithPermissions(['users.list', 'users.export']);

    $matrix = collect(app(GetRolePermissionMatrixUseCase::class)->execute($role))->keyBy('key');

    expect($matrix)->toHaveCount(6)
        ->and($matrix['users']['actions'])->toBe([
            'list' => true,
            'view' => false,
            'create' => false,
            'update' => false,
            'delete' => false,
            'deactivate' => false,
            'export' => true,
        ])
        ->and(array_unique(array_values($matrix['roles']['actions'])))->toBe([false]);
});

it('GetUserPermissionMatrixUseCase distingue heredados y excepciones', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list', 'users.view']));
    $users = Module::query()->where('key', 'users')->first();

    app(SyncUserPermissionsUseCase::class)->execute($user, [new ModulePermissionData($users->id, ['list', 'create'])]);

    $row = collect(app(GetUserPermissionMatrixUseCase::class)->execute($user->fresh()))->firstWhere('key', 'users');

    expect($row['actions']['list'])->toBe(['allowed' => true, 'inherited' => true, 'override' => null])
        ->and($row['actions']['view'])->toBe(['allowed' => false, 'inherited' => true, 'override' => 'revoke'])
        ->and($row['actions']['create'])->toBe(['allowed' => true, 'inherited' => false, 'override' => 'grant'])
        ->and($row['actions']['delete'])->toBe(['allowed' => false, 'inherited' => false, 'override' => null]);
});
