<?php

declare(strict_types=1);

namespace App\Application\Auth\DTOs;

use App\Domain\Auth\ValueObjects\TokenPair;
use App\Infrastructure\Persistence\Models\User;

final readonly class AuthResult
{
    public function __construct(
        public User $user,
        public TokenPair $tokens,
    ) {}
}
