<?php

use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(fn () => seedSystem());

it('exige permisos por acción', function (string $method, string $uri) {
    $module = Module::factory()->create();
    actingAsWithPermissions([]);

    $this->json($method, str_replace('{id}', (string) $module->id, $uri))->assertForbidden();
})->with([
    ['GET', '/api/v1/modules'],
    ['GET', '/api/v1/modules/tree'],
    ['GET', '/api/v1/modules/{id}'],
    ['POST', '/api/v1/modules'],
    ['PUT', '/api/v1/modules/{id}'],
    ['DELETE', '/api/v1/modules/{id}'],
    ['PATCH', '/api/v1/modules/{id}/status'],
    ['GET', '/api/v1/modules/export'],
]);

it('lista módulos con filtro de padre', function () {
    actingAsWithPermissions(['modules.list']);

    $this->getJson('/api/v1/modules?filter[parent_id]=null&sort=order')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('data.0.key', 'security');
});

it('devuelve el árbol del menú', function () {
    actingAsWithPermissions(['modules.list']);

    $this->getJson('/api/v1/modules/tree')
        ->assertOk()
        ->assertJsonPath('data.0.key', 'security')
        ->assertJsonCount(3, 'data.0.children');
});

it('crea un módulo con sus 7 permisos', function () {
    actingAsWithPermissions(['modules.create']);
    $parent = Module::query()->where('key', 'security')->first();

    $this->postJson('/api/v1/modules', [
        'key' => 'inventory',
        'name' => 'Inventario',
        'parent_id' => $parent->id,
        'icon' => 'pi pi-box',
        'route' => '/inventario',
        'order' => 10,
    ])
        ->assertCreated()
        ->assertJsonPath('data.key', 'inventory')
        ->assertJsonPath('data.parent.key', 'security')
        ->assertJsonCount(7, 'data.permissions');

    expect(Permission::query()->where('name', 'like', 'inventory.%')->count())->toBe(7);
});

it('valida la key del módulo', function () {
    actingAsWithPermissions(['modules.create']);

    $this->postJson('/api/v1/modules', ['key' => 'Con.Punto', 'name' => 'X'])->assertJsonValidationErrors('key');
    $this->postJson('/api/v1/modules', ['key' => 'users', 'name' => 'X'])->assertJsonValidationErrors('key');
});

it('muestra y actualiza un módulo (la key es inmutable)', function () {
    actingAsWithPermissions(['modules.view', 'modules.update']);
    $module = Module::factory()->create();

    $this->getJson("/api/v1/modules/{$module->id}")->assertOk()->assertJsonCount(7, 'data.permissions');

    $this->putJson("/api/v1/modules/{$module->id}", ['name' => 'Renombrado', 'order' => 3])
        ->assertOk()->assertJsonPath('data.name', 'Renombrado')->assertJsonPath('data.order', 3);

    $this->putJson("/api/v1/modules/{$module->id}", ['key' => 'otra'])->assertJsonValidationErrors('key');
});

it('impide ciclos al mover un módulo', function () {
    actingAsWithPermissions(['modules.update']);
    $security = Module::query()->where('key', 'security')->first();
    $users = Module::query()->where('key', 'users')->first();

    $this->putJson("/api/v1/modules/{$security->id}", ['parent_id' => $users->id])
        ->assertUnprocessable()->assertJsonPath('code', 'INVALID_MODULE_PARENT');
});

it('elimina un módulo y sus permisos; bloquea módulos con hijos', function () {
    actingAsWithPermissions(['modules.delete']);
    $module = Module::factory()->create();

    $this->deleteJson("/api/v1/modules/{$module->id}")->assertOk();
    expect(Permission::query()->where('module_id', $module->id)->exists())->toBeFalse();

    $security = Module::query()->where('key', 'security')->first();
    $this->deleteJson("/api/v1/modules/{$security->id}")->assertConflict()->assertJsonPath('code', 'MODULE_HAS_CHILDREN');
});

it('desactivar un módulo lo oculta del menú', function () {
    actingAsWithPermissions(['modules.deactivate', 'audit.list']);
    $audit = Module::query()->where('key', 'audit')->first();

    $this->getJson('/api/v1/auth/menu')->assertJsonPath('data.0.key', 'audit');

    $this->patchJson("/api/v1/modules/{$audit->id}/status", ['is_active' => false])->assertOk();

    $this->getJson('/api/v1/auth/menu')->assertJsonCount(0, 'data');
});

it('exporta módulos a PDF', function () {
    Pdf::fake();
    actingAsWithPermissions(['modules.export']);

    $this->get('/api/v1/modules/export?format=pdf')->assertOk();

    Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->contains('Reporte de módulos'));
});
