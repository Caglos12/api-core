<?php

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Permission\Contracts\PermissionSynchronizerInterface;
use App\Infrastructure\Persistence\Models\Permission;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Database\Seeders\ModuleSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Configuración
|--------------------------------------------------------------------------
| - tests/Unit/Domain        → pruebas unitarias puras (sin BD)
| - tests/Unit/UseCases      → casos de uso invocados directamente (BD sqlite en memoria)
| - tests/Unit/Infrastructure→ adaptadores (sincronizador de permisos, tokens)
| - tests/Feature/Api/V1     → pruebas instrumentadas HTTP de cada endpoint
*/

pest()->extend(TestCase::class)->in('Unit/Domain');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature', 'Unit/UseCases', 'Unit/Infrastructure');

/*
|--------------------------------------------------------------------------
| Helpers
|--------------------------------------------------------------------------
*/

/** Crea el menú base (users, roles, modules, audit) y los perfiles super-admin, admin y viewer. */
function seedSystem(): void
{
    test()->seed([ModuleSeeder::class, RoleSeeder::class]);
}

/** Usuario con un perfil existente y sus permisos materializados. */
function userWithRole(string $roleName = 'admin', array $attributes = []): User
{
    $role = Role::query()->where('name', $roleName)->firstOrFail();

    return assignRole(User::factory()->create($attributes), $role);
}

function assignRole(User $user, Role $role): User
{
    $user->syncRoles([$role]);
    app(PermissionSynchronizerInterface::class)->syncUser($user->load(['roles', 'permissionOverrides']));

    return $user->fresh();
}

/**
 * Perfil nuevo con exactamente esos permisos ("modulo.accion").
 *
 * @param  list<string>  $permissions
 */
function roleWithPermissions(array $permissions, array $attributes = []): Role
{
    $role = Role::factory()->create($attributes);
    $role->permissions()->sync(Permission::query()->whereIn('name', $permissions)->pluck('id'));
    app(PermissionSynchronizerInterface::class)->flushCaches();

    return $role;
}

/** Autentica (Sanctum::actingAs) un usuario cuyo perfil tiene exactamente esos permisos. */
function actingAsWithPermissions(array $permissions): User
{
    $user = assignRole(User::factory()->create(), roleWithPermissions($permissions));
    Sanctum::actingAs($user, [TokenServiceInterface::ABILITY_ACCESS]);

    return $user;
}

function actingAsAdmin(): User
{
    $user = userWithRole('admin');
    Sanctum::actingAs($user, [TokenServiceInterface::ABILITY_ACCESS]);

    return $user;
}

function actingAsSuperAdmin(): User
{
    $user = userWithRole(Role::SUPER_ADMIN);
    Sanctum::actingAs($user, [TokenServiceInterface::ABILITY_ACCESS]);

    return $user;
}

/** @return list<string> */
function permissionNames(User $user): array
{
    return $user->fresh()->load('permissions')->permissions->pluck('name')->sort()->values()->all();
}

/** Estructura estándar de éxito. */
function successEnvelope(): array
{
    return ['success', 'message', 'data'];
}
