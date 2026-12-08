<?php

namespace Database\Seeders;

use App\Application\User\DTOs\CreateUserData;
use App\Application\User\UseCases\CreateUserUseCase;
use App\Infrastructure\Persistence\Models\Role;
use App\Infrastructure\Persistence\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(CreateUserUseCase $createUser): void
    {
        if (User::query()->where('email', config('api.admin.email'))->exists()) {
            return;
        }

        $createUser->execute(new CreateUserData(
            name: config('api.admin.name'),
            email: config('api.admin.email'),
            password: config('api.admin.password'),
            roleId: Role::query()->where('name', Role::SUPER_ADMIN)->value('id'),
        ));
    }
}
