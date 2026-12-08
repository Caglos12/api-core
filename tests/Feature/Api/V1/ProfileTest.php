<?php

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\Laravel\getJson;
use function Pest\Laravel\putJson;
use function Pest\Laravel\withToken;

beforeEach(fn () => seedSystem());

it('exige sesión', function (string $method, string $uri) {
    $this->json($method, $uri)->assertUnauthorized();
})->with([
    ['GET', '/api/v1/profile'],
    ['PUT', '/api/v1/profile'],
    ['PUT', '/api/v1/profile/password'],
]);

it('muestra mi perfil aunque no tenga permisos de ningún módulo', function () {
    $user = actingAsWithPermissions([]);

    getJson('/api/v1/profile')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonStructure(['data' => ['id', 'name', 'email', 'role', 'permissions']]);
});

it('actualiza mi nombre y correo (el correo se guarda en minúsculas)', function () {
    $user = actingAsWithPermissions([]);

    putJson('/api/v1/profile', ['name' => '  Carlos Juárez ', 'email' => 'Carlos@Example.COM'])
        ->assertOk()
        ->assertJsonPath('message', 'Perfil actualizado correctamente.')
        ->assertJsonPath('data.name', 'Carlos Juárez')
        ->assertJsonPath('data.email', 'carlos@example.com');

    expect($user->fresh())->name->toBe('Carlos Juárez')->email->toBe('carlos@example.com');
});

it('permite conservar mi propio correo pero no usar el de otro usuario', function () {
    $user = actingAsWithPermissions([]);
    User::factory()->create(['email' => 'ocupado@example.com']);

    putJson('/api/v1/profile', ['name' => 'Ana López', 'email' => $user->email])->assertOk();

    putJson('/api/v1/profile', ['name' => 'Ana López', 'email' => 'ocupado@example.com'])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonPath('errors.email.0', 'El valor del campo correo electrónico ya está en uso.');
});

it('valida los campos obligatorios', function () {
    actingAsWithPermissions([]);

    putJson('/api/v1/profile', ['name' => '', 'email' => 'no-es-correo'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'email']);
});

it('no permite cambiar el perfil (rol) ni el estado desde mi perfil', function () {
    $user = actingAsWithPermissions([]);
    $roleId = $user->load('roles')->primaryRole()->id;

    putJson('/api/v1/profile', ['name' => 'Ana López', 'email' => $user->email, 'role_id' => 1, 'is_active' => false])->assertOk();

    $fresh = $user->fresh()->load('roles');
    expect($fresh->is_active)->toBeTrue()->and($fresh->primaryRole()->id)->toBe($roleId);
});

describe('cambio de contraseña', function () {
    beforeEach(function () {
        $this->user = userWithRole('viewer');
        $tokens = app(TokenServiceInterface::class);
        $this->current = $tokens->issue($this->user, 'laptop');
        $this->other = $tokens->issue($this->user, 'celular');
    });

    it('rechaza una contraseña actual incorrecta', function () {
        withToken($this->current->accessToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'incorrecta',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.current_password.0', 'La contraseña actual es incorrecta.');
    });

    it('exige confirmación, letras y números, y que sea distinta de la actual', function () {
        withToken($this->current->accessToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'password',
                'password' => 'password',
                'password_confirmation' => 'otra',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['password']);

        withToken($this->current->accessToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'password',
                'password' => '12345678',
                'password_confirmation' => '12345678',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.password.0', 'El campo nueva contraseña debe contener al menos una letra.');
    });

    it('cambia la contraseña y cierra solo las demás sesiones', function () {
        withToken($this->current->accessToken)
            ->putJson('/api/v1/profile/password', [
                'current_password' => 'password',
                'password' => 'NuevaClave123',
                'password_confirmation' => 'NuevaClave123',
            ])
            ->assertOk()
            ->assertJsonPath('message', 'Contraseña actualizada. Se cerraron tus otras sesiones.');

        expect(Hash::check('NuevaClave123', $this->user->fresh()->password))->toBeTrue()
              // La sesión actual (access + refresh) sigue viva…
            ->and(PersonalAccessToken::findToken($this->current->accessToken))->not->toBeNull()
            ->and(PersonalAccessToken::findToken($this->current->refreshToken))->not->toBeNull()
              // …y la del otro dispositivo se revocó
            ->and(PersonalAccessToken::findToken($this->other->accessToken))->toBeNull()
            ->and(PersonalAccessToken::findToken($this->other->refreshToken))->toBeNull();
    });
});
