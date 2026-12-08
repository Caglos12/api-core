<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Domain\User\Exceptions\SelfActionNotAllowedException;
use App\Infrastructure\Persistence\Models\User;

/** Activa / desactiva. Al desactivar se cierran todas sus sesiones. */
final readonly class ToggleUserStatusUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TokenServiceInterface $tokens,
    ) {}

    public function execute(User $user, bool $isActive, User $actor): User
    {
        if ($user->is($actor)) {
            throw new SelfActionNotAllowedException('cambiar el estado');
        }

        $this->users->update($user, ['is_active' => $isActive]);

        if (! $isActive) {
            $this->tokens->revokeAll($user);
        }

        return $user->load('roles');
    }
}
