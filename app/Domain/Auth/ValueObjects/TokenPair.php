<?php

declare(strict_types=1);

namespace App\Domain\Auth\ValueObjects;

use Carbon\CarbonImmutable;

final readonly class TokenPair
{
    public function __construct(
        public string $accessToken,
        public CarbonImmutable $accessTokenExpiresAt,
        public string $refreshToken,
        public CarbonImmutable $refreshTokenExpiresAt,
        public string $tokenType = 'Bearer',
    ) {}
}
