<?php

declare(strict_types=1);

namespace App\Application\Role\UseCases;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Role\Contracts\RoleRepositoryInterface;
use App\Domain\Shared\Enums\ExportFormat;
use App\Infrastructure\Persistence\Models\Role;
use Symfony\Component\HttpFoundation\Response;

final readonly class ExportRolesUseCase
{
    public function __construct(
        private RoleRepositoryInterface $roles,
        private ReportExporterInterface $exporter,
    ) {}

    public function execute(ExportFormat $format): Response
    {
        $rows = $this->roles->filtered()->map(static fn (Role $r): array => [
            $r->id,
            $r->name,
            $r->display_name,
            $r->description ?? '—',
            (int) $r->users_count,
            $r->is_active ? 'Activo' : 'Inactivo',
        ])->values()->all();

        return $this->exporter->download(new ReportDefinition(
            title: 'Reporte de perfiles',
            filename: 'perfiles',
            headings: ['ID', 'Clave', 'Nombre', 'Descripción', 'Usuarios', 'Estado'],
            rows: $rows,
        ), $format);
    }
}
