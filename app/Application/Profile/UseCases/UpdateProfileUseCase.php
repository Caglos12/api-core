<?php

declare(strict_types=1);

namespace App\Application\Profile\UseCases;

use App\Application\Profile\DTOs\UpdateProfileData;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;

final readonly class UpdateProfileUseCase
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function execute(User $user, UpdateProfileData $data): User
    {
        $this->users->update($user, [
            'name' => $data->name,
            'email' => mb_strtolower($data->email),
        ]);

        return $user->load(['roles', 'permissions']);
    }
}
