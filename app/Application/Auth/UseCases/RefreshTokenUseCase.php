<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Application\Auth\DTOs\AuthResult;
use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Auth\Exceptions\InvalidRefreshTokenException;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

final readonly class RefreshTokenUseCase
{
    public function __construct(private TokenServiceInterface $tokens) {}

    /** Rota el par: el refresh token usado queda invalidado (detección de reuso). */
    public function execute(mixed $currentToken): AuthResult
    {
        if (! $currentToken instanceof PersonalAccessToken) {
            throw new InvalidRefreshTokenException;
        }

        $user = $currentToken->tokenable;

        if (! $user instanceof User) {
            throw new InvalidRefreshTokenException;
        }

        $pair = $this->tokens->rotate($currentToken);

        return new AuthResult($user->load('roles'), $pair);
    }
}
