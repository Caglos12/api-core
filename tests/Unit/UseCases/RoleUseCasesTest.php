<?php

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Application\Role\DTOs\CreateRoleData;
use App\Application\Role\DTOs\UpdateRoleData;
use App\Application\Role\UseCases\CreateRoleUseCase;
use App\Application\Role\UseCases\DeleteRoleUseCase;
use App\Application\Role\UseCases\ListRolesUseCase;
use App\Application\Role\UseCases\SyncRolePermissionsUseCase;
use App\Application\Role\UseCases\ToggleRoleStatusUseCase;
use App\Application\Role\UseCases\UpdateRoleUseCase;
use App\Application\User\UseCases\SyncUserPermissionsUseCase;
use App\Domain\Role\Exceptions\ProtectedRoleException;
use App\Domain\Role\Exceptions\RoleInUseException;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Queue\Jobs\SyncRoleUsersPermissionsJob;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    seedSystem();
    $this->users = Module::query()->where('key', 'users')->first();
    $this->roles = Module::query()->where('key', 'roles')->first();
});

it('ListRolesUseCase pagina perfiles con conteo de usuarios', function () {
    userWithRole('viewer');

    $page = app(ListRolesUseCase::class)->execute(10);
    $viewer = collect($page->items())->firstWhere('name', 'viewer');

    expect($page->total())->toBe(3)->and($viewer->users_count)->toBe(1);
});

it('CreateRoleUseCase crea el perfil con su matriz de permisos', function () {
    $role = app(CreateRoleUseCase::class)->execute(CreateRoleData::from([
        'name' => 'supervisor',
        'display_name' => 'Supervisor',
        'permissions' => [['module_id' => $this->users->id, 'actions' => ['list', 'view', 'export']]],
    ]));

    expect($role->name)->toBe('supervisor')
        ->and($role->permissions->pluck('name')->sort()->values()->all())
        ->toBe(['users.export', 'users.list', 'users.view']);
});

it('UpdateRoleUseCase actualiza datos', function () {
    $role = Role::factory()->create();

    $updated = app(UpdateRoleUseCase::class)->execute($role, UpdateRoleData::from(['display_name' => 'Otro']));

    expect($updated->display_name)->toBe('Otro');
});

it('UpdateRoleUseCase protege al super admin', function () {
    app(UpdateRoleUseCase::class)->execute(Role::findByName(Role::SUPER_ADMIN, 'web'), UpdateRoleData::from(['display_name' => 'X']));
})->throws(ProtectedRoleException::class);

it('DeleteRoleUseCase elimina perfiles sin usuarios', function () {
    $role = Role::factory()->create();

    app(DeleteRoleUseCase::class)->execute($role);

    expect(Role::query()->find($role->id))->toBeNull();
});

it('DeleteRoleUseCase no elimina perfiles en uso', function () {
    userWithRole('viewer');

    app(DeleteRoleUseCase::class)->execute(Role::findByName('viewer', 'web'));
})->throws(RoleInUseException::class);

it('SyncRolePermissionsUseCase encola la propagación a los usuarios', function () {
    Queue::fake();
    $role = roleWithPermissions(['users.list']);

    app(SyncRolePermissionsUseCase::class)->execute($role, [new ModulePermissionData($this->users->id, ['list', 'view'])]);

    Queue::assertPushedOn('permissions', SyncRoleUsersPermissionsJob::class, fn ($job) => $job->roleId === $role->id);
});

it('SyncRolePermissionsUseCase actualiza a TODOS los usuarios del perfil conservando sus excepciones', function () {
    $role = roleWithPermissions(['users.list', 'users.view']);
    $plain = assignRole(User::factory()->create(), $role);
    $custom = assignRole(User::factory()->create(), $role);
    $other = userWithRole('viewer');
    $otherBefore = permissionNames($other);

    // $custom: sin users.view (revoke) y con roles.list (grant)
    app(SyncUserPermissionsUseCase::class)->execute($custom, [
        new ModulePermissionData($this->users->id, ['list']),
        new ModulePermissionData($this->roles->id, ['list']),
    ]);

    // el perfil ahora da users.list + users.view + users.create
    $affected = app(SyncRolePermissionsUseCase::class)->execute($role, [
        new ModulePermissionData($this->users->id, ['list', 'view', 'create']),
    ]);

    expect($affected)->toBe(2)
        ->and(permissionNames($plain))->toBe(['users.create', 'users.list', 'users.view'])
        ->and(permissionNames($custom))->toBe(['roles.list', 'users.create', 'users.list'])
        ->and(permissionNames($other))->toBe($otherBefore);
});

it('ToggleRoleStatusUseCase: un perfil inactivo deja de otorgar permisos', function () {
    $role = roleWithPermissions(['users.list']);
    $user = assignRole(User::factory()->create(), $role);

    app(ToggleRoleStatusUseCase::class)->execute($role, false);
    expect(permissionNames($user))->toBe([]);

    app(ToggleRoleStatusUseCase::class)->execute($role->fresh(), true);
    expect(permissionNames($user))->toBe(['users.list']);
});

it('ToggleRoleStatusUseCase protege al super admin', function () {
    app(ToggleRoleStatusUseCase::class)->execute(Role::findByName(Role::SUPER_ADMIN, 'web'), false);
})->throws(ProtectedRoleException::class);
