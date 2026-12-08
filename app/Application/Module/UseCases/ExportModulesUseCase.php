<?php

declare(strict_types=1);

namespace App\Application\Module\UseCases;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Module\Contracts\ModuleRepositoryInterface;
use App\Domain\Shared\Enums\ExportFormat;
use App\Infrastructure\Persistence\Models\Module;
use Symfony\Component\HttpFoundation\Response;

final readonly class ExportModulesUseCase
{
    public function __construct(
        private ModuleRepositoryInterface $modules,
        private ReportExporterInterface $exporter,
    ) {}

    public function execute(ExportFormat $format): Response
    {
        $rows = $this->modules->filtered()->map(static fn (Module $m): array => [
            $m->id,
            $m->key,
            $m->name,
            $m->parent?->name ?? '—',
            $m->route ?? '—',
            $m->order,
            $m->is_active ? 'Activo' : 'Inactivo',
        ])->values()->all();

        return $this->exporter->download(new ReportDefinition(
            title: 'Reporte de módulos',
            filename: 'modulos',
            headings: ['ID', 'Clave', 'Nombre', 'Módulo padre', 'Ruta', 'Orden', 'Estado'],
            rows: $rows,
        ), $format);
    }
}
