<?php

use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(fn () => seedSystem());

it('exige permisos por acción', function (string $method, string $uri) {
    $role = Role::factory()->create();
    actingAsWithPermissions([]);

    $this->json($method, str_replace('{id}', (string) $role->id, $uri))->assertForbidden();
})->with([
    ['GET', '/api/v1/roles'],
    ['GET', '/api/v1/roles/{id}'],
    ['POST', '/api/v1/roles'],
    ['PUT', '/api/v1/roles/{id}'],
    ['DELETE', '/api/v1/roles/{id}'],
    ['PATCH', '/api/v1/roles/{id}/status'],
    ['GET', '/api/v1/roles/export'],
    ['GET', '/api/v1/roles/{id}/permissions'],
    ['PUT', '/api/v1/roles/{id}/permissions'],
]);

it('lista perfiles con conteo de usuarios', function () {
    actingAsWithPermissions(['roles.list']);

    $this->getJson('/api/v1/roles?sort=name')
        ->assertOk()
        ->assertJsonStructure(['data' => [['id', 'name', 'display_name', 'is_active', 'is_protected', 'users_count']], 'meta'])
        ->assertJsonPath('meta.total', 4);
});

it('crea un perfil con permisos', function () {
    actingAsWithPermissions(['roles.create']);
    $users = Module::query()->where('key', 'users')->first();

    $this->postJson('/api/v1/roles', [
        'name' => 'capturista',
        'display_name' => 'Capturista',
        'permissions' => [['module_id' => $users->id, 'actions' => ['list', 'create']]],
    ])
        ->assertCreated()
        ->assertJsonPath('data.name', 'capturista')
        ->assertJsonPath('data.permissions', ['users.create', 'users.list']);
});

it('valida la clave del perfil', function () {
    actingAsWithPermissions(['roles.create']);

    $this->postJson('/api/v1/roles', ['name' => 'Con Espacios', 'display_name' => 'X'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');

    $this->postJson('/api/v1/roles', ['name' => 'admin', 'display_name' => 'X'])
        ->assertUnprocessable()->assertJsonValidationErrors('name');
});

it('muestra y actualiza un perfil', function () {
    actingAsWithPermissions(['roles.view', 'roles.update']);
    $role = Role::factory()->create();

    $this->getJson("/api/v1/roles/{$role->id}")->assertOk()->assertJsonPath('data.id', $role->id);

    $this->putJson("/api/v1/roles/{$role->id}", ['display_name' => 'Renombrado', 'description' => null])
        ->assertOk()
        ->assertJsonPath('data.display_name', 'Renombrado')
        ->assertJsonPath('data.description', null);
});

it('protege el perfil super admin', function () {
    actingAsSuperAdmin();
    $super = Role::findByName(Role::SUPER_ADMIN, 'web');

    $this->putJson("/api/v1/roles/{$super->id}", ['display_name' => 'X'])->assertForbidden()->assertJsonPath('code', 'PROTECTED_ROLE');
    $this->deleteJson("/api/v1/roles/{$super->id}")->assertForbidden();
    $this->patchJson("/api/v1/roles/{$super->id}/status", ['is_active' => false])->assertForbidden();
});

it('elimina un perfil sin usuarios y bloquea los que tienen', function () {
    actingAsWithPermissions(['roles.delete']);
    $free = Role::factory()->create();
    userWithRole('viewer');

    $this->deleteJson("/api/v1/roles/{$free->id}")->assertOk();
    $this->deleteJson('/api/v1/roles/'.Role::findByName('viewer', 'web')->id)
        ->assertConflict()
        ->assertJsonPath('code', 'ROLE_IN_USE')
        ->assertJsonPath('context.users_count', 1);
});

it('desactiva un perfil y sus usuarios pierden esos permisos', function () {
    actingAsWithPermissions(['roles.deactivate']);
    $role = roleWithPermissions(['users.list']);
    $user = assignRole(User::factory()->create(), $role);

    $this->patchJson("/api/v1/roles/{$role->id}/status", ['is_active' => false])
        ->assertOk()->assertJsonPath('data.is_active', false);

    expect(permissionNames($user))->toBe([]);
});

it('exporta perfiles', function () {
    Excel::fake();
    actingAsWithPermissions(['roles.export']);

    $this->get('/api/v1/roles/export')->assertOk();

    Excel::matchByRegex();
    Excel::assertDownloaded('/perfiles_.*\.xlsx/');
});
