<?php

declare(strict_types=1);

namespace App\Application\Shared\Contracts;

use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Shared\Enums\ExportFormat;
use Symfony\Component\HttpFoundation\Response;

interface ReportExporterInterface
{
    public function download(ReportDefinition $report, ExportFormat $format): Response;
}
