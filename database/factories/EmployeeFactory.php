<?php

namespace Database\Factories;

use App\Domain\Employee\ValueObjects\Curp;
use App\Infrastructure\Persistence\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * Genera CURP y RFC con formato válido y coherentes con la fecha de nacimiento.
 *
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    private const POSITIONS = ['Analista', 'Desarrollador', 'Contador', 'Recursos Humanos', 'Gerente de Ventas', 'Soporte Técnico', 'Auxiliar Administrativo'];

    private const STATES = ['AS', 'BC', 'DF', 'JC', 'MC', 'NL', 'PL', 'QT', 'VZ', 'YN'];

    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName().' '.fake()->lastName();
        $birthDate = CarbonImmutable::instance(fake()->dateTimeBetween('-60 years', '-18 years'))->startOfDay();
        $initials = $this->initials();

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'curp' => $this->curp($initials, $birthDate),
            'rfc' => $initials.$birthDate->format('ymd').strtoupper(Str::random(2)).fake()->randomDigit(),
            'birth_date' => $birthDate->toDateString(),
            'position' => fake()->randomElement(self::POSITIONS),
            'address' => fake()->streetAddress().', '.fake()->city(),
            'personal_email' => fake()->unique()->freeEmail(),
            'institutional_email' => fake()->unique()->userName().'@empresa.com',
            'phone' => fake()->numerify('55########'),
            'emergency_contact_name' => fake()->name(),
            'emergency_contact_phone' => fake()->numerify('55########'),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }

    /** Iniciales únicas (letra + vocal + 2 letras) para que CURP y RFC no choquen. */
    private function initials(): string
    {
        return fake()->unique()->regexify('[B-DF-HJ-NP-TV-Z][AEIOU][A-Z]{2}');
    }

    private function curp(string $initials, CarbonImmutable $birthDate): string
    {
        $homoclave = $birthDate->year < 2000 ? (string) fake()->randomDigit() : fake()->randomElement(range('A', 'Z'));

        $first17 = $initials
            .$birthDate->format('ymd')
            .fake()->randomElement(['H', 'M'])
            .fake()->randomElement(self::STATES)
            .fake()->regexify('[B-DF-HJ-NP-TV-Z]{3}')
            .$homoclave;

        return $first17.Curp::checkDigit($first17);
    }
}
