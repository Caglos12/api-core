<?php

use App\Application\Employee\DTOs\CreateEmployeeData;
use App\Application\Employee\DTOs\UpdateEmployeeData;
use App\Application\Employee\UseCases\CreateEmployeeUseCase;
use App\Application\Employee\UseCases\DeleteEmployeeUseCase;
use App\Application\Employee\UseCases\ToggleEmployeeStatusUseCase;
use App\Application\Employee\UseCases\UpdateEmployeeUseCase;
use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Infrastructure\Persistence\Models\Employee;

beforeEach(function () {
    $this->employees = Mockery::mock(EmployeeRepositoryInterface::class);
});

it('CreateEmployeeUseCase envía los atributos en snake_case al repositorio', function () {
    $data = new CreateEmployeeData(
        firstName: 'Carlos',
        lastName: 'Gómez Martínez',
        curp: 'GOMC900115HDFRRL01',
        rfc: 'GOMC900115RL9',
        birthDate: '1990-01-15',
        position: 'Analista',
        address: 'Av. Siempre Viva 742',
        personalEmail: null,
        institutionalEmail: 'carlos@empresa.com',
        phone: '5512345678',
        emergencyContactName: 'María Gómez',
        emergencyContactPhone: '5587654321',
    );

    $this->employees->shouldReceive('create')
        ->once()
        ->withArgs(fn (array $attributes) => $attributes['first_name'] === 'Carlos'
              && $attributes['institutional_email'] === 'carlos@empresa.com'
              && $attributes['emergency_contact_phone'] === '5587654321'
              && $attributes['is_active'] === true)
        ->andReturn(new Employee);

    (new CreateEmployeeUseCase($this->employees))->execute($data);
});

it('UpdateEmployeeUseCase solo actualiza los campos enviados', function () {
    $employee = new Employee;
    $this->employees->shouldReceive('update')->once()->with($employee, ['position' => 'Gerente'])->andReturn($employee);

    (new UpdateEmployeeUseCase($this->employees))->execute($employee, UpdateEmployeeData::from(['position' => 'Gerente']));
});

it('UpdateEmployeeUseCase no toca la BD si no se envía nada', function () {
    $this->employees->shouldNotReceive('update');

    (new UpdateEmployeeUseCase($this->employees))->execute(new Employee, UpdateEmployeeData::from([]));
});

it('ToggleEmployeeStatusUseCase cambia solo el estado', function () {
    $employee = new Employee;
    $this->employees->shouldReceive('update')->once()->with($employee, ['is_active' => false])->andReturn($employee);

    (new ToggleEmployeeStatusUseCase($this->employees))->execute($employee, false);
});

it('DeleteEmployeeUseCase elimina mediante el repositorio', function () {
    $employee = new Employee;
    $this->employees->shouldReceive('delete')->once()->with($employee);

    (new DeleteEmployeeUseCase($this->employees))->execute($employee);
});
