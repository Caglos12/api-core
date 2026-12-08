<?php

declare(strict_types=1);

namespace App\Application\Auth\UseCases;

use App\Infrastructure\Persistence\Models\User;

final readonly class GetProfileUseCase
{
    public function execute(User $user): User
    {
        return $user->load(['roles', 'permissions']);
    }
}
