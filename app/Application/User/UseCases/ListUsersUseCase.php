<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Domain\User\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListUsersUseCase
{
    public function __construct(private UserRepositoryInterface $users) {}

    public function execute(int $perPage): LengthAwarePaginator
    {
        return $this->users->paginate($perPage);
    }
}
