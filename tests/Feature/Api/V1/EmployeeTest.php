<?php

use App\Infrastructure\Persistence\Models\Employee;
use Laravel\Sanctum\Sanctum;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Activitylog\Models\Activity;
use Spatie\LaravelPdf\Facades\Pdf;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\json;
use function Pest\Laravel\patchJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

beforeEach(fn () => seedSystem());

/** Datos válidos y coherentes entre sí (CURP, RFC y fecha de nacimiento). */
function employeePayload(array $overrides = []): array
{
    return [
        'first_name' => 'Carlos',
        'last_name' => 'Gómez Martínez',
        'curp' => 'gomc900115hdfrrl01',
        'rfc' => 'gomc900115rl9',
        'birth_date' => '1990-01-15',
        'position' => 'Analista',
        'address' => 'Av. Reforma 123, CDMX',
        'personal_email' => 'Carlos.Personal@Gmail.com',
        'institutional_email' => 'carlos.gomez@empresa.com',
        'phone' => '55 1234-5678',
        'emergency_contact_name' => 'María Gómez',
        'emergency_contact_phone' => '55-8765-4321',
        ...$overrides,
    ];
}

it('exige permisos por acción', function (string $method, string $uri) {
    $employee = Employee::factory()->create();
    actingAsWithPermissions([]);

    json($method, str_replace('{id}', (string) $employee->id, $uri))->assertForbidden();
})->with([
    ['GET', '/api/v1/employees'],
    ['GET', '/api/v1/employees/{id}'],
    ['POST', '/api/v1/employees'],
    ['PUT', '/api/v1/employees/{id}'],
    ['DELETE', '/api/v1/employees/{id}'],
    ['PATCH', '/api/v1/employees/{id}/status'],
    ['GET', '/api/v1/employees/export'],
]);

it('lista con paginación, búsqueda y orden por nombre completo', function () {
    actingAsWithPermissions(['employees.list']);
    Employee::factory()->create(['first_name' => 'Zoe', 'last_name' => 'Álvarez Ruiz']);
    Employee::factory()->create(['first_name' => 'Ana', 'last_name' => 'Zamora Díaz']);
    Employee::factory()->inactive()->create(['first_name' => 'Luis', 'last_name' => 'Pérez Soto']);

    getJson('/api/v1/employees?per_page=2')
        ->assertOk()
        ->assertJsonPath('meta.total', 3)
        ->assertJsonPath('data.0.full_name', 'Zoe Álvarez Ruiz')
        ->assertJsonStructure(['data' => [['id', 'full_name', 'curp', 'rfc', 'birth_date', 'age', 'position', 'is_active']], 'meta', 'links']);

    getJson('/api/v1/employees?filter[search]=zamora')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.first_name', 'Ana');
    getJson('/api/v1/employees?filter[is_active]=0')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.first_name', 'Luis');
});

it('registra un empleado normalizando los datos', function () {
    actingAsWithPermissions(['employees.create']);

    postJson('/api/v1/employees', employeePayload())
        ->assertCreated()
        ->assertJsonPath('message', 'Empleado registrado correctamente.')
        ->assertJsonPath('data.curp', 'GOMC900115HDFRRL01')
        ->assertJsonPath('data.rfc', 'GOMC900115RL9')
        ->assertJsonPath('data.personal_email', 'carlos.personal@gmail.com')
        ->assertJsonPath('data.phone', '5512345678')
        ->assertJsonPath('data.emergency_contact_phone', '5587654321')
        ->assertJsonPath('data.full_name', 'Carlos Gómez Martínez')
        ->assertJsonPath('data.is_active', true);

    expect(Activity::query()->where('log_name', 'employees')->where('event', 'created')->exists())->toBeTrue();
});

it('valida campos obligatorios y formatos', function () {
    actingAsWithPermissions(['employees.create']);

    postJson('/api/v1/employees', [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'first_name',
            'last_name',
            'curp',
            'rfc',
            'birth_date',
            'position',
            'address',
            'institutional_email',
            'phone',
            'emergency_contact_name',
            'emergency_contact_phone',
        ])
        ->assertJsonMissingValidationErrors(['personal_email']);

    postJson('/api/v1/employees', employeePayload(['curp' => 'GOMC900115HDFRRL02', 'phone' => '123']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.curp.0', 'La CURP no es válida. Revisa los 18 caracteres.')
        ->assertJsonPath('errors.phone.0', 'El número telefónico debe tener 10 dígitos.');
});

it('verifica que CURP y RFC coincidan con la fecha de nacimiento', function () {
    actingAsWithPermissions(['employees.create']);

    postJson('/api/v1/employees', employeePayload(['birth_date' => '1990-01-16']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.birth_date.0', 'La fecha de nacimiento no coincide con la CURP.')
        ->assertJsonPath('errors.rfc.0', 'El RFC no corresponde a la fecha de nacimiento.');
});

it('no permite CURP, RFC ni correo institucional duplicados', function () {
    actingAsWithPermissions(['employees.create']);
    Employee::factory()->create(['curp' => 'GOMC900115HDFRRL01', 'rfc' => 'GOMC900115RL9', 'institutional_email' => 'carlos.gomez@empresa.com']);

    postJson('/api/v1/employees', employeePayload())
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['curp', 'rfc', 'institutional_email']);
});

it('muestra un empleado y responde 404 si no existe', function () {
    actingAsWithPermissions(['employees.view']);
    $employee = Employee::factory()->create(['birth_date' => now()->subYears(30)->subDay()->toDateString()]);

    getJson("/api/v1/employees/{$employee->id}")->assertOk()->assertJsonPath('data.id', $employee->id)->assertJsonPath('data.age', 30);
    getJson('/api/v1/employees/999999')->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
});

it('actualiza parcialmente y revalida contra los datos actuales', function () {
    actingAsWithPermissions(['employees.create', 'employees.update']);
    $id = postJson('/api/v1/employees', employeePayload())->json('data.id');

    putJson("/api/v1/employees/{$id}", ['position' => 'Gerente', 'curp' => 'GOMC900115HDFRRL01'])
        ->assertOk()
        ->assertJsonPath('data.position', 'Gerente')
        ->assertJsonPath('data.first_name', 'Carlos');

    // Solo cambia la fecha: ya no coincide con la CURP/RFC guardados
    putJson("/api/v1/employees/{$id}", ['birth_date' => '1991-01-15'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['birth_date', 'rfc']);
});

it('activa/desactiva y elimina', function () {
    actingAsWithPermissions(['employees.deactivate', 'employees.delete']);
    $employee = Employee::factory()->create();

    patchJson("/api/v1/employees/{$employee->id}/status", ['is_active' => false])
        ->assertOk()
        ->assertJsonPath('message', 'Empleado desactivado.')
        ->assertJsonPath('data.is_active', false);

    deleteJson("/api/v1/employees/{$employee->id}")->assertOk()->assertJsonPath('message', 'Empleado eliminado correctamente.');
    expect(Employee::query()->find($employee->id))->toBeNull();
});

it('exporta a Excel y PDF', function () {
    actingAsWithPermissions(['employees.export']);
    Employee::factory()->count(3)->create();
    Excel::fake();
    Pdf::fake();

    get('/api/v1/employees/export?format=xlsx')->assertOk();
    Excel::matchByRegex();
    Excel::assertDownloaded('/empleados_.*\.xlsx/');

    get('/api/v1/employees/export?format=pdf')->assertOk();
    Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->contains('Reporte de empleados'));
});

it('el perfil viewer puede listar y ver pero no crear', function () {
    $user = userWithRole('viewer');
    Sanctum::actingAs($user, ['access-api']);

    getJson('/api/v1/employees')->assertOk();
    postJson('/api/v1/employees', employeePayload())->assertForbidden();
});
