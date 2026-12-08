<?php

namespace Database\Seeders;

use App\Infrastructure\Persistence\Models\Employee;
use Illuminate\Database\Seeder;

/** Datos de ejemplo para desarrollo (no se ejecuta en producción). */
class EmployeeSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || Employee::query()->exists()) {
            return;
        }

        Employee::factory()->count(25)->create();
        Employee::factory()->count(3)->inactive()->create();
    }
}
