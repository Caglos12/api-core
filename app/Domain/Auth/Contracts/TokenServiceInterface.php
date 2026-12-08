<?php

declare(strict_types=1);

namespace App\Domain\Auth\Contracts;

use App\Domain\Auth\ValueObjects\TokenPair;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

interface TokenServiceInterface
{
    public const ABILITY_ACCESS = 'access-api';

    public const ABILITY_REFRESH = 'issue-access-token';

    /** Emite un par access/refresh token ligado a un dispositivo. */
    public function issue(User $user, string $device): TokenPair;

    /** Invalida el par del refresh token recibido y emite uno nuevo (rotación). */
    public function rotate(PersonalAccessToken $refreshToken): TokenPair;

    /** Revoca el par (access + refresh) al que pertenece el token. */
    public function revokePair(PersonalAccessToken $token): void;

    /** Revoca todos los tokens del usuario (todas las sesiones). */
    public function revokeAll(User $user): void;

    /** Revoca todas las sesiones del usuario excepto el par al que pertenece $current. */
    public function revokeOthers(User $user, PersonalAccessToken $current): void;
}
