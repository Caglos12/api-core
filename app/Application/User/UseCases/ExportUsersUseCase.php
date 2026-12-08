<?php

declare(strict_types=1);

namespace App\Application\User\UseCases;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Shared\Enums\ExportFormat;
use App\Domain\User\Contracts\UserRepositoryInterface;
use App\Infrastructure\Persistence\Models\User;
use Symfony\Component\HttpFoundation\Response;

/** Exporta respetando los mismos filtros/orden del listado. */
final readonly class ExportUsersUseCase
{
    public function __construct(
        private UserRepositoryInterface $users,
        private ReportExporterInterface $exporter,
    ) {}

    public function execute(ExportFormat $format): Response
    {
        $rows = $this->users->filtered()->map(static fn (User $u): array => [
            $u->id,
            $u->name,
            $u->email,
            $u->primaryRole()?->display_name ?? '—',
            $u->is_active ? 'Activo' : 'Inactivo',
            $u->last_login_at?->format('d/m/Y H:i') ?? '—',
            $u->created_at?->format('d/m/Y H:i'),
        ])->values()->all();

        return $this->exporter->download(new ReportDefinition(
            title: 'Reporte de usuarios',
            filename: 'usuarios',
            headings: ['ID', 'Nombre', 'Correo', 'Perfil', 'Estado', 'Último acceso', 'Alta'],
            rows: $rows,
        ), $format);
    }
}
