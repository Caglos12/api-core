<?php

use App\Application\Profile\DTOs\UpdateProfileData;
use App\Application\Profile\UseCases\ChangePasswordUseCase;
use App\Application\Profile\UseCases\UpdateProfileUseCase;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

describe('UpdateProfileUseCase', function () {
    it('guarda nombre y correo normalizado', function () {
        $user = User::factory()->create();
        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('update')
            ->once()
            ->with($user, ['name' => 'Ana', 'email' => 'ana@example.com'])
            ->andReturn($user);

        (new UpdateProfileUseCase($users))->execute($user, new UpdateProfileData('Ana', 'ANA@Example.com'));
    });
});

describe('ChangePasswordUseCase', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->users = Mockery::mock(UserRepositoryInterface::class);
        $this->tokens = Mockery::mock(TokenServiceInterface::class);
        $this->useCase = new ChangePasswordUseCase($this->users, $this->tokens);
        $this->users->shouldReceive('update')->once()->with($this->user, ['password' => 'NuevaClave123'])->andReturn($this->user);
    });

    it('conserva la sesión actual y revoca las demás', function () {
        $current = new PersonalAccessToken;
        $this->tokens->shouldReceive('revokeOthers')->once()->with($this->user, $current);
        $this->tokens->shouldNotReceive('revokeAll');

        $this->useCase->execute($this->user, 'NuevaClave123', $current);
    });

    it('sin token actual (p. ej. sesión transitoria) revoca todas', function () {
        $this->tokens->shouldReceive('revokeAll')->once()->with($this->user);

        $this->useCase->execute($this->user, 'NuevaClave123', null);
    });
});
