<?php

use App\Domain\Employee\ValueObjects\Curp;

it('acepta CURP válidas (formato, fecha y dígito verificador)', function (string $curp) {
    expect(Curp::isValid($curp))->toBeTrue();
})->with([
    'ejemplo público de RENAPO' => 'HEGG560427MVZRRL04',
    'nacido antes del 2000' => 'GOMC900115HDFRRL01',
    'nacido desde el 2000 (homoclave letra)' => 'LOPA050320MJCPRNA1',
    'en minúsculas y con espacios' => '  gomc900115hdfrrl01 ',
]);

it('rechaza CURP inválidas', function (string $curp) {
    expect(Curp::isValid($curp))->toBeFalse();
})->with([
    'dígito verificador incorrecto' => 'GOMC900115HDFRRL02',
    'mes 13' => 'GOMC901315HDFRRL01',
    '31 de febrero' => 'GOMC900231HDFRRL01',
    'entidad inexistente' => 'GOMC900115HXXRRL01',
    'longitud incorrecta' => 'GOMC900115HDFRRL0',
    'vacía' => '',
]);

it('obtiene la fecha de nacimiento con el siglo correcto', function (string $curp, string $date) {
    expect(Curp::from($curp)->birthDate()->toDateString())->toBe($date);
})->with([
    ['GOMC900115HDFRRL01', '1990-01-15'],
    ['LOPA050320MJCPRNA1', '2005-03-20'],
]);

it('lanza excepción al construir una CURP inválida', function () {
    Curp::from('NOVALIDA');
})->throws(InvalidArgumentException::class);
