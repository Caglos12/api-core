<?php

use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    seedSystem();
    $this->usersModule = Module::query()->where('key', 'users')->first();
    $this->rolesModule = Module::query()->where('key', 'roles')->first();
});

it('muestra la matriz de permisos del usuario', function () {
    actingAsWithPermissions(['users.view']);
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list']));

    $this->getJson("/api/v1/users/{$user->id}/permissions")
        ->assertOk()
        ->assertJsonCount(6, 'data')
        ->assertJsonPath('data.1.key', 'users')
        ->assertJsonPath('data.1.actions.list', ['allowed' => true, 'inherited' => true, 'override' => null])
        ->assertJsonPath('data.1.actions.create', ['allowed' => false, 'inherited' => false, 'override' => null]);
});

it('personaliza los permisos de un usuario', function () {
    actingAsWithPermissions(['users.update']);
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list', 'users.view']));

    $this->putJson("/api/v1/users/{$user->id}/permissions", [
        'permissions' => [
            ['module_id' => $this->usersModule->id, 'actions' => ['list']],
            ['module_id' => $this->rolesModule->id, 'actions' => ['list', 'export']],
        ],
    ])
        ->assertOk()
        ->assertJsonPath('data', ['grants' => 2, 'revokes' => 1]);

    expect(permissionNames($user))->toBe(['roles.export', 'roles.list', 'users.list']);
});

it('valida la matriz', function () {
    actingAsWithPermissions(['users.update']);
    $user = User::factory()->create();

    $this->putJson("/api/v1/users/{$user->id}/permissions", [
        'permissions' => [['module_id' => 99999, 'actions' => ['volar']]],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['permissions.0.module_id', 'permissions.0.actions.0']);
});

it('una matriz vacía quita todos los permisos', function () {
    actingAsWithPermissions(['users.update']);
    $user = userWithRole('viewer');

    $this->putJson("/api/v1/users/{$user->id}/permissions", ['permissions' => []])->assertOk();

    expect(permissionNames($user))->toBe([]);
});

it('restablece los permisos del perfil', function () {
    actingAsWithPermissions(['users.update']);
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list']));
    $this->putJson("/api/v1/users/{$user->id}/permissions", ['permissions' => []])->assertOk();

    $this->deleteJson("/api/v1/users/{$user->id}/permissions")->assertOk();

    expect(permissionNames($user))->toBe(['users.list']);
});

it('el permiso retirado se refleja inmediatamente en la autorización', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list']));
    actingAsSuperAdmin();
    $this->putJson("/api/v1/users/{$user->id}/permissions", ['permissions' => []])->assertOk();

    Sanctum::actingAs($user->fresh(), ['access-api']);

    $this->getJson('/api/v1/users')->assertForbidden();
});
