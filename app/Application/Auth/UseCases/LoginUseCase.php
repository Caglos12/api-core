<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTOs\AuthResult;
use App\Application\Auth\DTOs\LoginData;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Auth\Exceptions\InactiveUserException;
use App\Domain\Auth\Exceptions\InvalidCredentialsException;
use App\Domain\User\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Hashing\Hasher;

final readonly class LoginUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TokenServiceInterface $tokens,
        private Hasher $hasher,
    ) {}

    public function execute(LoginData $data, ?string $ip = null): AuthResult
    {
        $user = $this->users->findByEmail($data->email);

        if ($user === null || ! $this->hasher->check($data->password, $user->password)) {
            throw new InvalidCredentialsException;
        }

        if (! $user->is_active) {
            throw new InactiveUserException;
        }

        $this->users->update($user, ['last_login_at' => now()]);

        $pair = $this->tokens->issue($user, $data->deviceName);

        activity('auth')
            ->performedOn($user)
            ->causedBy($user)
            ->event('login')
            ->withProperties(['device' => $data->deviceName, 'ip' => $ip])
            ->log('Inicio de sesión');

        return new AuthResult($user, $pair);
    }
}
