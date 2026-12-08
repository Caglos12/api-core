<?php

declare(strict_types=1);

namespace App\Infrastructure\Auth;

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Auth\Exceptions\InactiveUserException;
use App\Domain\Auth\Exceptions\InvalidRefreshTokenException;
use App\Domain\Auth\ValueObjects\TokenPair;
use App\Infrastructure\Persistence\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Access token (corta vida, ability "access-api") + refresh token (larga vida,
 * ability "issue-access-token"). Ambos comparten un "pairId" dentro del nombre:
 *   "{tipo}|{pairId}|{dispositivo}"
 * para poder revocarlos juntos y rotarlos en cada refresh.
 */
final class SanctumTokenService implements TokenServiceInterface
{
    private const SEPARATOR = '|';

    public function issue(User $user, string $device): TokenPair
    {
        $pairId = (string) Str::uuid();
        $device = Str::limit(str_replace(self::SEPARATOR, '-', $device), 100, '');

        $now = CarbonImmutable::now();
        $accessExpiresAt = $now->addMinutes((int) config('api.tokens.access_ttl'));
        $refreshExpiresAt = $now->addMinutes((int) config('api.tokens.refresh_ttl'));

        $access = $user->createToken(
            $this->name('access', $pairId, $device),
            [self::ABILITY_ACCESS],
            $accessExpiresAt,
        );

        $refresh = $user->createToken(
            $this->name('refresh', $pairId, $device),
            [self::ABILITY_REFRESH],
            $refreshExpiresAt,
        );

        return new TokenPair(
            accessToken: $access->plainTextToken,
            accessTokenExpiresAt: $accessExpiresAt,
            refreshToken: $refresh->plainTextToken,
            refreshTokenExpiresAt: $refreshExpiresAt,
        );
    }

    public function rotate(PersonalAccessToken $refreshToken): TokenPair
    {
        if (
            ! $refreshToken->can(self::ABILITY_REFRESH)
            || ($refreshToken->expires_at !== null && $refreshToken->expires_at->isPast())
        ) {
            throw new InvalidRefreshTokenException;
        }

        $user = $refreshToken->tokenable;

        if (! $user instanceof User) {
            throw new InvalidRefreshTokenException;
        }

        if (! $user->is_active) {
            $this->revokeAll($user);

            throw new InactiveUserException;
        }

        [,, $device] = $this->parse($refreshToken->name);

        $this->revokePair($refreshToken);

        return $this->issue($user, $device);
    }

    public function revokePair(PersonalAccessToken $token): void
    {
        [, $pairId] = $this->parse($token->name);

        PersonalAccessToken::query()
            ->where('tokenable_type', $token->tokenable_type)
            ->where('tokenable_id', $token->tokenable_id)
            ->where(function ($query) use ($pairId, $token): void {
                $query->where('name', 'like', '%'.self::SEPARATOR.$pairId.self::SEPARATOR.'%')
                    ->orWhere('id', $token->id);
            })
            ->delete();
    }

    public function revokeAll(User $user): void
    {
        $user->tokens()->delete();
    }

    private function name(string $type, string $pairId, string $device): string
    {
        return implode(self::SEPARATOR, [$type, $pairId, $device]);
    }

    /** @return array{0: string, 1: string, 2: string} */
    private function parse(string $name): array
    {
        $parts = explode(self::SEPARATOR, $name, 3);

        return [$parts[0] ?? '', $parts[1] ?? Str::uuid()->toString(), $parts[2] ?? 'api'];
    }

    public function revokeOthers(User $user, PersonalAccessToken $current): void
    {
        [, $pairId] = $this->parse($current->name);

        $user->tokens()
            ->where('id', '!=', $current->id)
            ->where('name', 'not like', '%'.self::SEPARATOR.$pairId.self::SEPARATOR.'%')
            ->delete();
    }
}
