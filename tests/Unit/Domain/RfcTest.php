<?php

use App\Domain\Employee\ValueObjects\Rfc;
use Carbon\CarbonImmutable;

it('valida el formato de RFC de persona física', function (string $rfc, bool $valid) {
    expect(Rfc::isValid($rfc))->toBe($valid);
})->with([
    ['GOMC900115RL9', true],
    ['gomc900115rla', true],
    ['ÑAÑO900115AB1', true],
    ['GOM900115RL9', false],   // persona moral (12): no aplica
    ['GOMC901315RL9', false],  // mes 13
    ['GOMC900115RLB', false],  // verificador solo dígito o "A"
]);

it('compara la fecha del RFC con la fecha de nacimiento', function () {
    $rfc = Rfc::from('GOMC900115RL9');

    expect($rfc->matchesBirthDate(CarbonImmutable::parse('1990-01-15')))->toBeTrue()
        ->and($rfc->matchesBirthDate(CarbonImmutable::parse('1990-01-16')))->toBeFalse();
});
