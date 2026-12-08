<?php

declare(strict_types=1);

namespace App\Application\Employee\UseCases;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Employee\Contracts\EmployeeRepositoryInterface;
use App\Domain\Shared\Enums\ExportFormat;
use App\Infrastructure\Persistence\Models\Employee;
use Symfony\Component\HttpFoundation\Response;

final readonly class ExportEmployeesUseCase
{
    public function __construct(
        private EmployeeRepositoryInterface $employees,
        private ReportExporterInterface $exporter,
    ) {}

    public function execute(ExportFormat $format): Response
    {
        $rows = $this->employees->filtered()->map(static fn (Employee $e): array => [
            $e->id,
            $e->full_name,
            $e->curp,
            $e->rfc,
            $e->position,
            $e->institutional_email,
            $e->phone,
            $e->is_active ? 'Activo' : 'Inactivo',
        ])->values()->all();

        return $this->exporter->download(new ReportDefinition(
            title: 'Reporte de empleados',
            filename: 'empleados',
            headings: ['ID', 'Nombre', 'CURP', 'RFC', 'Puesto', 'Correo institucional', 'Teléfono', 'Estado'],
            rows: $rows,
        ), $format);
    }
}
