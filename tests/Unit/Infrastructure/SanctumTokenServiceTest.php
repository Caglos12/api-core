<?php

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\Auth\Exceptions\InactiveUserException;
use App\Domain\Auth\Exceptions\InvalidRefreshTokenException;
use App\Infrastructure\Persistence\Models\User;
use Laravel\Sanctum\PersonalAccessToken;

beforeEach(fn () => $this->tokens = app(TokenServiceInterface::class));

it('emite access y refresh con abilities y expiraciones distintas', function () {
    config(['api.tokens.access_ttl' => 15, 'api.tokens.refresh_ttl' => 60]);

    $pair = $this->tokens->issue(User::factory()->create(), 'web');
    $access = PersonalAccessToken::findToken($pair->accessToken);
    $refresh = PersonalAccessToken::findToken($pair->refreshToken);

    expect($access->abilities)->toBe([TokenServiceInterface::ABILITY_ACCESS])
        ->and($refresh->abilities)->toBe([TokenServiceInterface::ABILITY_REFRESH])
        ->and((int) round(now()->diffInMinutes($access->expires_at)))->toBe(15)
        ->and((int) round(now()->diffInMinutes($refresh->expires_at)))->toBe(60);
});

it('no rota un refresh token expirado', function () {
    $pair = $this->tokens->issue(User::factory()->create(), 'web');
    $this->travel(8)->days();

    $this->tokens->rotate(PersonalAccessToken::findToken($pair->refreshToken));
})->throws(InvalidRefreshTokenException::class);

it('no rota tokens de usuarios inactivos y les revoca todo', function () {
    $user = User::factory()->create();
    $pair = $this->tokens->issue($user, 'web');
    $user->update(['is_active' => false]);

    try {
        $this->tokens->rotate(PersonalAccessToken::findToken($pair->refreshToken));
    } finally {
        expect($user->tokens()->count())->toBe(0);
    }
})->throws(InactiveUserException::class);

it('revokeOthers conserva el par actual y elimina los demás', function () {
    $user = User::factory()->create();
    $current = $this->tokens->issue($user, 'laptop');
    $other = $this->tokens->issue($user, 'celular');

    $this->tokens->revokeOthers($user, PersonalAccessToken::findToken($current->accessToken));

    expect(PersonalAccessToken::findToken($current->accessToken))->not->toBeNull()
        ->and(PersonalAccessToken::findToken($current->refreshToken))->not->toBeNull()
        ->and(PersonalAccessToken::findToken($other->accessToken))->toBeNull()
        ->and(PersonalAccessToken::findToken($other->refreshToken))->toBeNull();
});
