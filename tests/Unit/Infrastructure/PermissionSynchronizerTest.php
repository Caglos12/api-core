<?php

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Domain\Permission\Enums\OverrideType;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use App\Infrastructure\Persistence\Models\User;
use App\Infrastructure\Persistence\Models\UserPermissionOverride;
use App\Infrastructure\Queue\Jobs\SyncRoleUsersPermissionsJob;

beforeEach(function () {
    seedSystem();
    $this->sync = app(PermissionSynchronizerInterface::class);
});

it('genera permisos de forma idempotente', function () {
    $module = Module::factory()->create();

    $this->sync->generateModulePermissions($module);
    $this->sync->generateModulePermissions($module);

    expect(Permission::query()->where('module_id', $module->id)->count())->toBe(7);
});

it('calcula efectivos = (perfil ∪ grants) − revokes', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list', 'users.view']));
    $grant = Permission::findByName('roles.list', 'web');
    $revoke = Permission::findByName('users.view', 'web');

    UserPermissionOverride::query()->insert([
        ['user_id' => $user->id, 'permission_id' => $grant->id, 'type' => OverrideType::Grant->value, 'created_at' => now(), 'updated_at' => now()],
        ['user_id' => $user->id, 'permission_id' => $revoke->id, 'type' => OverrideType::Revoke->value, 'created_at' => now(), 'updated_at' => now()],
    ]);

    $this->sync->syncUser($user->fresh());

    expect(permissionNames($user))->toBe(['roles.list', 'users.list']);
});

it('el revoke individual realmente bloquea la verificación de spatie', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.view']));
    UserPermissionOverride::query()->create([
        'user_id' => $user->id,
        'permission_id' => Permission::findByName('users.view', 'web')->id,
        'type' => OverrideType::Revoke,
    ]);

    $this->sync->syncUser($user->fresh());

    expect($user->fresh()->can('users.view'))->toBeFalse();
});

it('resuelve la matriz a ids de permisos', function () {
    $users = Module::query()->where('key', 'users')->first();

    $ids = $this->sync->resolvePermissionIds([
        new ModulePermissionData($users->id, ['list', 'export']),
    ]);

    expect(Permission::query()->whereIn('id', $ids)->pluck('name')->sort()->values()->all())
        ->toBe(['users.export', 'users.list']);
});

it('el job propaga los permisos del perfil a sus usuarios', function () {
    $role = roleWithPermissions(['users.list']);
    $user = assignRole(User::factory()->create(), $role);
    $role->permissions()->sync(Permission::query()->whereIn('name', ['audit.list', 'audit.view'])->pluck('id'));

    (new SyncRoleUsersPermissionsJob($role->id))->handle($this->sync);

    expect(permissionNames($user))->toBe(['audit.list', 'audit.view']);
});
