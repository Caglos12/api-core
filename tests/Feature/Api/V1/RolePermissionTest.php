<?php

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Application\User\UseCases\SyncUserPermissionsUseCase;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Queue\Jobs\SyncRoleUsersPermissionsJob;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    seedSystem();
    $this->users = Module::query()->where('key', 'users')->first();
    $this->audit = Module::query()->where('key', 'audit')->first();
});

it('muestra la matriz del perfil', function () {
    actingAsWithPermissions(['roles.view']);
    $role = roleWithPermissions(['audit.list']);

    $this->getJson("/api/v1/roles/{$role->id}/permissions")
        ->assertOk()
        ->assertJsonPath('data.4.key', 'audit')
        ->assertJsonPath('data.4.actions.list', true)
        ->assertJsonPath('data.4.actions.view', false);
});

it('al actualizar los permisos del perfil se actualizan todos sus usuarios', function () {
    actingAsWithPermissions(['roles.update']);
    $role = roleWithPermissions(['users.list']);
    $a = assignRole(User::factory()->create(), $role);
    $b = assignRole(User::factory()->create(), $role);

    // excepción individual en $b: grant de audit.export
    app(SyncUserPermissionsUseCase::class)->execute($b, [
        new ModulePermissionData($this->users->id, ['list']),
        new ModulePermissionData($this->audit->id, ['export']),
    ]);

    $this->putJson("/api/v1/roles/{$role->id}/permissions", [
        'permissions' => [
            ['module_id' => $this->users->id, 'actions' => ['list', 'view']],
            ['module_id' => $this->audit->id, 'actions' => ['list']],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data.users_affected', 2);

    expect(permissionNames($a))->toBe(['audit.list', 'users.list', 'users.view'])
        ->and(permissionNames($b))->toBe(['audit.export', 'audit.list', 'users.list', 'users.view']);
});

it('la propagación corre en la cola "permissions"', function () {
    Queue::fake();
    actingAsWithPermissions(['roles.update']);
    $role = roleWithPermissions([]);

    $this->putJson("/api/v1/roles/{$role->id}/permissions", ['permissions' => []])->assertOk();

    Queue::assertPushedOn('permissions', SyncRoleUsersPermissionsJob::class);
});

it('lista el catálogo de acciones', function () {
    actingAsWithPermissions([]);

    $this->getJson('/api/v1/permissions/actions')
        ->assertOk()
        ->assertJsonCount(7, 'data')
        ->assertJsonPath('data.0', ['value' => 'list', 'label' => 'Listar']);
});
