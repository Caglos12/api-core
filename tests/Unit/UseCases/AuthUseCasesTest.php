<?php

use App\Application\Auth\DTOs\LoginData;
use App\Application\Auth\UseCases\GetUserMenuUseCase;
use App\Application\Auth\UseCases\LoginUseCase;
use App\Application\Auth\UseCases\LogoutUseCase;
use App\Application\Auth\UseCases\RefreshTokenUseCase;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Auth\Exceptions\InactiveUserException;
use App\Domain\Auth\Exceptions\InvalidCredentialsException;
use App\Domain\Auth\Exceptions\InvalidRefreshTokenException;
use App\Domain\Auth\ValueObjects\TokenPair;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Hashing\Hasher;
use Laravel\Sanctum\PersonalAccessToken;

describe('LoginUseCase (con dobles de prueba)', function () {
    beforeEach(function () {
        $this->users = Mockery::mock(UserRepositoryInterface::class);
        $this->tokens = Mockery::mock(TokenServiceInterface::class);
        $this->useCase = new LoginUseCase($this->users, $this->tokens, app(Hasher::class));
        $this->pair = new TokenPair('access', CarbonImmutable::now(), 'refresh', CarbonImmutable::now());
    });

    it('emite tokens con credenciales válidas', function () {
        $user = User::factory()->create(['email' => 'a@a.com']);

        $this->users->shouldReceive('findByEmail')->with('a@a.com')->andReturn($user);
        $this->users->shouldReceive('update')->once()->andReturn($user);
        $this->tokens->shouldReceive('issue')->with($user, 'tests')->once()->andReturn($this->pair);

        $result = $this->useCase->execute(new LoginData('a@a.com', 'password', 'tests'));

        expect($result->tokens)->toBe($this->pair)->and($result->user)->toBe($user);
    });

    it('rechaza contraseña incorrecta', function () {
        $this->users->shouldReceive('findByEmail')->andReturn(User::factory()->create());
        $this->tokens->shouldNotReceive('issue');

        $this->useCase->execute(new LoginData('x@x.com', 'incorrecta'));
    })->throws(InvalidCredentialsException::class);

    it('rechaza usuario inexistente', function () {
        $this->users->shouldReceive('findByEmail')->andReturnNull();

        $this->useCase->execute(new LoginData('nadie@x.com', 'password'));
    })->throws(InvalidCredentialsException::class);

    it('rechaza usuario inactivo', function () {
        $this->users->shouldReceive('findByEmail')->andReturn(User::factory()->inactive()->create());
        $this->tokens->shouldNotReceive('issue');

        $this->useCase->execute(new LoginData('x@x.com', 'password'));
    })->throws(InactiveUserException::class);
});

describe('Refresh y logout', function () {
    it('rota el par de tokens', function () {
        $user = User::factory()->create();
        $pair = app(TokenServiceInterface::class)->issue($user, 'tests');
        $refresh = PersonalAccessToken::findToken($pair->refreshToken);

        $result = app(RefreshTokenUseCase::class)->execute($refresh);

        expect($result->tokens->refreshToken)->not->toBe($pair->refreshToken)
            ->and(PersonalAccessToken::findToken($pair->refreshToken))->toBeNull()
            ->and(PersonalAccessToken::findToken($pair->accessToken))->toBeNull()
            ->and($user->tokens()->count())->toBe(2);
    });

    it('no acepta un access token para refrescar', function () {
        $pair = app(TokenServiceInterface::class)->issue(User::factory()->create(), 'tests');

        app(RefreshTokenUseCase::class)->execute(PersonalAccessToken::findToken($pair->accessToken));
    })->throws(InvalidRefreshTokenException::class);

    it('no acepta tokens que no sean de Sanctum', function () {
        app(RefreshTokenUseCase::class)->execute(null);
    })->throws(InvalidRefreshTokenException::class);

    it('logout revoca solo el par actual', function () {
        $user = User::factory()->create();
        $service = app(TokenServiceInterface::class);
        $current = $service->issue($user, 'web');
        $service->issue($user, 'mobile');

        app(LogoutUseCase::class)->execute($user, PersonalAccessToken::findToken($current->accessToken));

        expect($user->tokens()->count())->toBe(2)
            ->and(PersonalAccessToken::findToken($current->refreshToken))->toBeNull();
    });

    it('logout global revoca todos los tokens', function () {
        $user = User::factory()->create();
        $service = app(TokenServiceInterface::class);
        $service->issue($user, 'web');
        $service->issue($user, 'mobile');

        app(LogoutUseCase::class)->execute($user, null, everywhere: true);

        expect($user->tokens()->count())->toBe(0);
    });
});

describe('GetUserMenuUseCase', function () {
    beforeEach(fn () => seedSystem());

    it('muestra solo los módulos con permiso list y sus acciones', function () {
        $user = assignRole(User::factory()->create(), roleWithPermissions(['users.list', 'users.create']));

        $menu = app(GetUserMenuUseCase::class)->execute($user);

        expect($menu)->toHaveCount(1)
            ->and($menu[0]['key'])->toBe('security')
            ->and(array_column($menu[0]['children'], 'key'))->toBe(['users'])
            ->and($menu[0]['children'][0]['permissions'])->toBe(['list', 'create']);
    });

    it('al super admin le muestra todo con todas las acciones', function () {
        $menu = app(GetUserMenuUseCase::class)->execute(userWithRole('super-admin'));

        expect(array_column($menu, 'key'))->toBe(['security', 'audit', 'employees'])
            ->and($menu[0]['children'])->toHaveCount(3)
            ->and($menu[1]['permissions'])->toHaveCount(7);
    });

    it('oculta módulos inactivos', function () {
        Module::query()->where('key', 'users')->update(['is_active' => false]);
        $user = userWithRole('admin');

        $menu = app(GetUserMenuUseCase::class)->execute($user);

        expect(array_column($menu[0]['children'], 'key'))->toBe(['roles', 'modules']);
    });
});
