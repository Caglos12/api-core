<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Domain\User\Exceptions\SelfActionNotAllowedException;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\DB;

/** Borrado lógico (soft delete) + revocación de todas sus sesiones. */
final readonly class DeleteUserUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private TokenServiceInterface $tokens,
    ) {}

    public function execute(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new SelfActionNotAllowedException('eliminar');
        }

        DB::transaction(function () use ($user): void {
            $this->tokens->revokeAll($user);
            $this->users->delete($user);
        });
    }
}
