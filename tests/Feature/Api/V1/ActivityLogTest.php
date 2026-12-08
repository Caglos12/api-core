<?php

use App\Infrastructure\Persistence\Models\Role;
use Spatie\Activitylog\Models\Activity;

beforeEach(fn () => seedSystem());

it('registra cambios y se consulta con permiso audit.list', function () {
    actingAsWithPermissions(['audit.list', 'roles.create']);

    $this->postJson('/api/v1/roles', ['name' => 'auditado', 'display_name' => 'Auditado'])->assertCreated();
    $role = Role::findByName('auditado', 'web');

    $this->getJson('/api/v1/activity-logs?filter[log_name]=roles')
        ->assertOk()
        ->assertJsonPath('data.0.event', 'created')
        ->assertJsonPath('data.0.subject_type', 'role')
        ->assertJsonPath('data.0.subject_id', $role->id);
});

it('registra el inicio de sesión', function () {
    $user = userWithRole('admin', ['email' => 'log@test.com']);

    $this->postJson('/api/v1/auth/login', ['email' => 'log@test.com', 'password' => 'password'])->assertOk();

    $this->assertDatabaseHas('activity_log', [
        'log_name' => 'auth',
        'event' => 'login',
        'subject_id' => $user->id,
        'subject_type' => 'user',
    ]);
});

it('exige el permiso audit.list', function () {
    actingAsWithPermissions(['users.list']);

    $this->getJson('/api/v1/activity-logs')->assertForbidden();
});

it('muestra el detalle de un registro con permiso audit.view', function () {
    actingAsWithPermissions(['audit.view', 'roles.create']);

    $this->postJson('/api/v1/roles', ['name' => 'detalle', 'display_name' => 'Detalle'])->assertCreated();
    $activity = Activity::query()->where('log_name', 'roles')->latest('id')->firstOrFail();

    $this->getJson("/api/v1/activity-logs/{$activity->id}")
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $activity->id)
        ->assertJsonPath('data.event', 'created')
        ->assertJsonPath('data.properties.attributes.name', 'detalle');
});

it('responde 404 si el registro no existe y 403 sin audit.view', function () {
    actingAsWithPermissions(['audit.view']);
    $this->getJson('/api/v1/activity-logs/999999')->assertNotFound();

    actingAsWithPermissions(['audit.list']);
    $this->getJson('/api/v1/activity-logs/1')->assertForbidden();
});
