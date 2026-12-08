<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class LogoutUseCase
{
    public function __construct(private TokenServiceInterface $tokens) {}

    /**
     * @param  bool  $everywhere  true = cierra todas las sesiones del usuario
     */
    public function execute(User $user, mixed $currentToken, bool $everywhere = false): void
    {
        if ($everywhere) {
            $this->tokens->revokeAll($user);
        } elseif ($currentToken instanceof PersonalAccessToken) {
            $this->tokens->revokePair($currentToken);
        }

        activity('auth')
            ->performedOn($user)
            ->causedBy($user)
            ->event($everywhere ? 'logout_all' : 'logout')
            ->log($everywhere ? 'Cierre de todas las sesiones' : 'Cierre de sesión');
    }
}
