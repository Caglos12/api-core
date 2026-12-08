<?php

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(fn () => seedSystem());

describe('autorización', function () {
    it('exige el permiso de cada acción', function (string $method, string $uri, string $permission) {
        $target = User::factory()->create();
        $uri = str_replace('{id}', (string) $target->id, $uri);

        actingAsWithPermissions([]);
        $this->json($method, $uri)->assertForbidden()->assertJsonPath('code', 'FORBIDDEN');
    })->with([
        ['GET', '/api/v1/users', 'users.list'],
        ['GET', '/api/v1/users/{id}', 'users.view'],
        ['POST', '/api/v1/users', 'users.create'],
        ['PUT', '/api/v1/users/{id}', 'users.update'],
        ['DELETE', '/api/v1/users/{id}', 'users.delete'],
        ['PATCH', '/api/v1/users/{id}/status', 'users.deactivate'],
        ['GET', '/api/v1/users/export', 'users.export'],
    ]);

    it('el super admin pasa cualquier permiso', function () {
        actingAsSuperAdmin();

        $this->getJson('/api/v1/users')->assertOk();
    });
});

it('lista usuarios paginados con formato estándar', function () {
    actingAsWithPermissions(['users.list']);
    User::factory()->count(3)->create();

    $this->getJson('/api/v1/users?per_page=2')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('meta.per_page', 2)
        ->assertJsonPath('meta.total', 4)
        ->assertJsonStructure(['success', 'message', 'data' => [['id', 'name', 'email', 'is_active', 'role']], 'links', 'meta']);
});

it('filtra y ordena (spatie/laravel-query-builder)', function () {
    actingAsWithPermissions(['users.list']);
    User::factory()->create(['name' => 'Zoe Buscada']);
    User::factory()->create(['name' => 'Ana Buscada', 'is_active' => false]);

    $this->getJson('/api/v1/users?filter[search]=Buscada&sort=name')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.name', 'Ana Buscada');

    $this->getJson('/api/v1/users?filter[search]=Buscada&filter[is_active]=0')
        ->assertJsonCount(1, 'data');

    $this->getJson('/api/v1/users?filter[inexistente]=x')->assertStatus(400);
});

it('filtra por perfil', function () {
    actingAsWithPermissions(['users.list']);
    userWithRole('viewer');
    $viewer = Role::findByName('viewer', 'web');

    $this->getJson("/api/v1/users?filter[role_id]={$viewer->id}")
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.role.name', 'viewer');
});

it('muestra un usuario con perfil y permisos', function () {
    actingAsWithPermissions(['users.view']);
    $user = userWithRole('viewer');

    $this->getJson("/api/v1/users/{$user->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.role.name', 'viewer')
        ->assertJsonPath('data.is_super_admin', false);
});

it('responde 404 estandarizado', function () {
    actingAsWithPermissions(['users.view']);

    $this->getJson('/api/v1/users/999999')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
});

it('crea un usuario con su perfil', function () {
    actingAsWithPermissions(['users.create']);
    $role = Role::findByName('viewer', 'web');

    $this->postJson('/api/v1/users', [
        'name' => 'Nuevo Usuario',
        'email' => 'nuevo@test.com',
        'password' => 'Secreto123',
        'role_id' => $role->id,
    ])
        ->assertCreated()
        ->assertJsonPath('message', 'Usuario creado correctamente.')
        ->assertJsonPath('data.role.id', $role->id);

    $user = User::query()->where('email', 'nuevo@test.com')->firstOrFail();
    expect(permissionNames($user))->toContain('users.list', 'users.view')->not->toContain('users.create');
});

it('valida la creación', function () {
    actingAsWithPermissions(['users.create']);
    User::factory()->create(['email' => 'dup@test.com']);

    $this->postJson('/api/v1/users', ['email' => 'dup@test.com', 'password' => '123', 'role_id' => 9999])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email', 'password', 'role_id']);
});

it('actualiza un usuario', function () {
    actingAsWithPermissions(['users.update']);
    $user = userWithRole('viewer');

    $this->putJson("/api/v1/users/{$user->id}", ['name' => 'Editado', 'email' => $user->email])
        ->assertOk()
        ->assertJsonPath('data.name', 'Editado');
});

it('cambia el perfil del usuario', function () {
    actingAsWithPermissions(['users.update']);
    $user = userWithRole('viewer');
    $admin = Role::findByName('admin', 'web');

    $this->patchJson("/api/v1/users/{$user->id}", ['role_id' => $admin->id])
        ->assertOk()
        ->assertJsonPath('data.role.name', 'admin');

    expect(permissionNames($user))->toContain('users.delete');
});

it('elimina (soft delete) un usuario', function () {
    actingAsWithPermissions(['users.delete']);
    $user = User::factory()->create();

    $this->deleteJson("/api/v1/users/{$user->id}")->assertOk()->assertJsonPath('data', null);

    $this->assertSoftDeleted($user);
});

it('no permite eliminarse a sí mismo', function () {
    $me = actingAsWithPermissions(['users.delete']);

    $this->deleteJson("/api/v1/users/{$me->id}")->assertForbidden()->assertJsonPath('code', 'SELF_ACTION_NOT_ALLOWED');
});

it('desactiva un usuario y revoca sus sesiones', function () {
    actingAsWithPermissions(['users.deactivate']);
    $user = User::factory()->create();
    app(TokenServiceInterface::class)->issue($user, 'web');

    $this->patchJson("/api/v1/users/{$user->id}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('data.is_active', false)
        ->assertJsonPath('message', 'Usuario desactivado.');

    expect($user->tokens()->count())->toBe(0);
});

it('exporta usuarios a Excel', function () {
    Excel::fake();
    actingAsWithPermissions(['users.export']);

    $this->get('/api/v1/users/export?format=xlsx')->assertOk();

    Excel::matchByRegex();
    Excel::assertDownloaded('/usuarios_.*\.xlsx/');
});

it('exporta usuarios a PDF', function () {
    Pdf::fake();
    actingAsWithPermissions(['users.export']);

    $this->get('/api/v1/users/export?format=pdf')->assertOk();

    Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->contains('Reporte de usuarios'));
});

it('valida el formato de exportación', function () {
    actingAsWithPermissions(['users.export']);

    $this->getJson('/api/v1/users/export?format=docx')->assertUnprocessable()->assertJsonValidationErrors('format');
});
