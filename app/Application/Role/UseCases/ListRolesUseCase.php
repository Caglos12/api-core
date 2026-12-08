<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Domain\Role\Contracts\RoleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListRolesUseCase
{
    public function __construct(private RoleRepositoryInterface $roles) {}

    public function execute(int $perPage): LengthAwarePaginator
    {
        return $this->roles->paginate($perPage);
    }
}
