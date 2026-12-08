<?php

use App\Application\Permission\DTOs\ModulePermissionData;
use App\Application\User\DTOs\CreateUserData;
use App\Application\User\DTOs\UpdateUserData;
use App\Application\User\UseCases\CreateUserUseCase;
use App\Application\User\UseCases\DeleteUserUseCase;
use App\Application\User\UseCases\ExportUsersUseCase;
use App\Application\User\UseCases\ListUsersUseCase;
use App\Application\User\UseCases\ResetUserPermissionsUseCase;
use App\Application\User\UseCases\SyncUserPermissionsUseCase;
use App\Application\User\UseCases\ToggleUserStatusUseCase;
use App\Application\User\UseCases\UpdateUserUseCase;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Permission\Enums\OverrideType;
use App\Domain\Shared\Enums\ExportFormat;
use App\Domain\User\Exceptions\SelfActionNotAllowedException;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;

beforeEach(fn () => seedSystem());

it('ListUsersUseCase pagina usuarios', function () {
    User::factory()->count(5)->create();

    $page = app(ListUsersUseCase::class)->execute(2);

    expect($page->total())->toBe(5)->and($page->items())->toHaveCount(2);
});

it('CreateUserUseCase asigna perfil y copia sus permisos', function () {
    $role = roleWithPermissions(['users.list', 'users.view']);

    $user = app(CreateUserUseCase::class)->execute(new CreateUserData(
        name: 'Ana',
        email: 'ana@test.com',
        password: 'Secreto123',
        roleId: $role->id,
    ));

    expect($user->primaryRole()->id)->toBe($role->id)
        ->and(permissionNames($user))->toBe(['users.list', 'users.view'])
        ->and(Hash::check('Secreto123', $user->password))->toBeTrue();
});

it('UpdateUserUseCase actualiza datos sin tocar permisos', function () {
    $user = userWithRole('viewer');
    $before = permissionNames($user);

    $updated = app(UpdateUserUseCase::class)->execute($user, UpdateUserData::from(['name' => 'Nuevo']));

    expect($updated->name)->toBe('Nuevo')->and(permissionNames($updated))->toBe($before);
});

it('UpdateUserUseCase al cambiar perfil descarta excepciones y aplica el nuevo perfil', function () {
    $user = userWithRole('viewer');
    $usersModule = Module::query()->where('key', 'users')->first();
    app(SyncUserPermissionsUseCase::class)->execute($user, [new ModulePermissionData($usersModule->id, ['list', 'create'])]);

    $newRole = roleWithPermissions(['roles.list']);
    $updated = app(UpdateUserUseCase::class)->execute($user->fresh(), UpdateUserData::from(['role_id' => $newRole->id]));

    expect($updated->primaryRole()->id)->toBe($newRole->id)
        ->and($updated->permissionOverrides()->count())->toBe(0)
        ->and(permissionNames($updated))->toBe(['roles.list']);
});

it('DeleteUserUseCase hace soft delete y revoca tokens', function () {
    $actor = userWithRole('admin');
    $user = userWithRole('viewer');
    app(TokenServiceInterface::class)->issue($user, 'tests');

    app(DeleteUserUseCase::class)->execute($user, $actor);

    expect(User::query()->find($user->id))->toBeNull()
        ->and(User::withTrashed()->find($user->id))->not->toBeNull()
        ->and($user->tokens()->count())->toBe(0);
});

it('DeleteUserUseCase impide eliminarse a sí mismo', function () {
    $actor = userWithRole('admin');

    app(DeleteUserUseCase::class)->execute($actor, $actor);
})->throws(SelfActionNotAllowedException::class);

it('ToggleUserStatusUseCase desactiva y revoca sesiones', function () {
    $actor = userWithRole('admin');
    $user = userWithRole('viewer');
    app(TokenServiceInterface::class)->issue($user, 'tests');

    $result = app(ToggleUserStatusUseCase::class)->execute($user, false, $actor);

    expect($result->is_active)->toBeFalse()->and($user->tokens()->count())->toBe(0);
});

it('ToggleUserStatusUseCase impide desactivarse a sí mismo', function () {
    $actor = userWithRole('admin');

    app(ToggleUserStatusUseCase::class)->execute($actor, false, $actor);
})->throws(SelfActionNotAllowedException::class);

it('SyncUserPermissionsUseCase guarda grants y revokes respecto al perfil', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list', 'users.view']));
    $users = Module::query()->where('key', 'users')->first();
    $roles = Module::query()->where('key', 'roles')->first();

    // quita users.view (revoke) y agrega roles.list (grant)
    $result = app(SyncUserPermissionsUseCase::class)->execute($user, [
        new ModulePermissionData($users->id, ['list']),
        new ModulePermissionData($roles->id, ['list']),
    ]);

    expect($result)->toBe(['grants' => 1, 'revokes' => 1])
        ->and(permissionNames($user))->toBe(['roles.list', 'users.list'])
        ->and($user->permissionOverrides()->where('type', OverrideType::Grant->value)->count())->toBe(1)
        ->and($user->permissionOverrides()->where('type', OverrideType::Revoke->value)->count())->toBe(1);
});

it('ResetUserPermissionsUseCase vuelve a los permisos del perfil', function () {
    $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list']));
    $roles = Module::query()->where('key', 'roles')->first();
    app(SyncUserPermissionsUseCase::class)->execute($user, [new ModulePermissionData($roles->id, ['list'])]);

    app(ResetUserPermissionsUseCase::class)->execute($user->fresh());

    expect(permissionNames($user))->toBe(['users.list'])
        ->and($user->permissionOverrides()->count())->toBe(0);
});

it('ExportUsersUseCase genera el Excel', function () {
    Excel::fake();
    userWithRole('viewer');

    $response = app(ExportUsersUseCase::class)->execute(ExportFormat::Xlsx);

    expect($response->getStatusCode())->toBe(200);
    Excel::matchByRegex();
    Excel::assertDownloaded('/usuarios_\d{8}_\d{6}\.xlsx/');
});
