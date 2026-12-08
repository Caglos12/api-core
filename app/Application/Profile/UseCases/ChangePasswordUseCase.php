<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Cambia la contraseña y cierra las demás sesiones del usuario (otros
 * navegadores/dispositivos). La sesión actual sigue activa.
 * La contraseña actual se valida antes, en el FormRequest (regla current_password).
 */
final readonly class ChangePasswordUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TokenServiceInterface $tokens,
    ) {}

    public function execute(User $user, string $newPassword, ?PersonalAccessToken $currentToken): void
    {
        DB::transaction(function () use ($user, $newPassword, $currentToken): void {
            // El cast "hashed" del modelo cifra la contraseña al guardarla
            $this->users->update($user, ['password' => $newPassword]);

            $currentToken === null
                  ? $this->tokens->revokeAll($user)
                  : $this->tokens->revokeOthers($user, $currentToken);
        });
    }
}
