<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final readonly class ListModulesUseCase
{
    public function __construct(private ModuleRepositoryInterface $modules) {}

    public function execute(int $perPage): LengthAwarePaginator
    {
        return $this->modules->paginate($perPage);
    }
}
