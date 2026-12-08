<?php

use App\Infrastructure\Persistence\Models\User;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    seedSystem();
    $this->user = userWithRole('admin', ['email' => 'admin@test.com']);
});

function login(string $email = 'admin@test.com', string $password = 'password'): TestResponse
{
    return test()->postJson('/api/v1/auth/login', [
        'email' => $email,
        'password' => $password,
        'device_name' => 'pest',
    ]);
}

it('inicia sesión y devuelve access + refresh token', function () {
    login()
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.user.email', 'admin@test.com')
        ->assertJsonStructure([
            'success',
            'message',
            'data' => [
                'access_token',
                'access_token_expires_at',
                'refresh_token',
                'refresh_token_expires_at',
                'user' => ['id', 'name', 'email', 'role' => ['id', 'name', 'display_name'], 'permissions'],
            ],
        ]);

    expect($this->user->fresh()->last_login_at)->not->toBeNull();
});

it('rechaza credenciales inválidas con formato estándar', function () {
    login(password: 'incorrecta')
        ->assertUnauthorized()
        ->assertExactJson([
            'success' => false,
            'message' => 'Las credenciales proporcionadas son incorrectas.',
            'code' => 'INVALID_CREDENTIALS',
            'errors' => null,
        ]);
});

it('rechaza usuarios inactivos', function () {
    $this->user->update(['is_active' => false]);

    login()->assertForbidden()->assertJsonPath('code', 'USER_INACTIVE');
});

it('valida los datos del login', function () {
    $this->postJson('/api/v1/auth/login', [])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'VALIDATION_ERROR')
        ->assertJsonValidationErrors(['email', 'password']);
});

it('limita intentos de login', function () {
    foreach (range(1, 5) as $i) {
        login(password: 'mal');
    }

    login(password: 'mal')->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS');
});

it('el access token da acceso y el refresh token no', function () {
    $tokens = login()->json('data');

    $this->resetAuth()->withToken($tokens['access_token'])->getJson('/api/v1/auth/me')
        ->assertOk()->assertJsonPath('data.email', 'admin@test.com');

    $this->resetAuth()->withToken($tokens['refresh_token'])->getJson('/api/v1/auth/me')
        ->assertForbidden()->assertJsonPath('code', 'INVALID_TOKEN_ABILITY');
});

it('el access token no sirve para refrescar', function () {
    $tokens = login()->json('data');

    $this->withToken($tokens['access_token'])->postJson('/api/v1/auth/refresh')
        ->assertForbidden()->assertJsonPath('code', 'INVALID_TOKEN_ABILITY');
});

it('refresca y rota los tokens', function () {
    $old = login()->json('data');

    $new = $this->resetAuth()->withToken($old['refresh_token'])->postJson('/api/v1/auth/refresh')
        ->assertOk()
        ->assertJsonStructure(['data' => ['access_token', 'refresh_token']])
        ->json('data');

    expect($new['access_token'])->not->toBe($old['access_token']);

    // el par anterior quedó invalidado
    $this->resetAuth()->withToken($old['refresh_token'])->postJson('/api/v1/auth/refresh')->assertUnauthorized();
    $this->resetAuth()->withToken($old['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->resetAuth()->withToken($new['access_token'])->getJson('/api/v1/auth/me')->assertOk();
});

it('el access token expira', function () {
    $tokens = login()->json('data');

    $this->travel(config('api.tokens.access_ttl') + 1)->minutes();

    $this->resetAuth()->withToken($tokens['access_token'])->getJson('/api/v1/auth/me')
        ->assertUnauthorized()->assertJsonPath('code', 'UNAUTHENTICATED');

    $this->resetAuth()->withToken($tokens['refresh_token'])->postJson('/api/v1/auth/refresh')->assertOk();
});

it('logout revoca el access y su refresh token', function () {
    $tokens = login()->json('data');

    $this->resetAuth()->withToken($tokens['access_token'])->postJson('/api/v1/auth/logout')
        ->assertOk()->assertJsonPath('success', true);

    $this->resetAuth()->withToken($tokens['access_token'])->getJson('/api/v1/auth/me')->assertUnauthorized();
    $this->resetAuth()->withToken($tokens['refresh_token'])->postJson('/api/v1/auth/refresh')->assertUnauthorized();
});

it('logout-all cierra todas las sesiones', function () {
    $web = login()->json('data');
    login();

    $this->resetAuth()->withToken($web['access_token'])->postJson('/api/v1/auth/logout-all')->assertOk();

    expect($this->user->tokens()->count())->toBe(0);
});

it('un usuario desactivado pierde el acceso aunque tenga token', function () {
    $tokens = login()->json('data');
    User::query()->whereKey($this->user->id)->update(['is_active' => false]);

    $this->resetAuth()->withToken($tokens['access_token'])->getJson('/api/v1/auth/me')
        ->assertForbidden()->assertJsonPath('code', 'USER_INACTIVE');
});

it('devuelve el menú filtrado por permisos', function () {
    actingAsWithPermissions(['roles.list', 'roles.view', 'audit.list']);

    $this->getJson('/api/v1/auth/menu')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonPath('data.0.key', 'security')
        ->assertJsonPath('data.0.children.0.key', 'roles')
        ->assertJsonPath('data.0.children.0.permissions', ['list', 'view'])
        ->assertJsonPath('data.1.key', 'audit');
});

it('responde 401 estandarizado sin token', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertUnauthorized()
        ->assertJson(['success' => false, 'code' => 'UNAUTHENTICATED']);
});
