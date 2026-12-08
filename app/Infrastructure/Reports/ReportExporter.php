<?php

declare(strict_types=1);

namespace App\Infrastructure\Reports;

use App\Application\Shared\Contracts\ReportExporterInterface;
use App\Application\Shared\Reports\ReportDefinition;
use App\Domain\Shared\Enums\ExportFormat;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\LaravelPdf\Enums\Format;
use Spatie\LaravelPdf\Facades\Pdf;
use Symfony\Component\HttpFoundation\Response;

final class ReportExporter implements ReportExporterInterface
{
    public function download(ReportDefinition $report, ExportFormat $format): Response
    {
        $filename = $report->filename.'_'.now()->format('Ymd_His');

        return match ($format) {
            ExportFormat::Xlsx => Excel::download(new ArrayReportExport($report), "{$filename}.xlsx"),
            ExportFormat::Pdf => Pdf::view('reports.table', [
                'title' => $report->title,
                'headings' => $report->headings,
                'rows' => $report->rows,
                'generatedAt' => now(),
            ])
                ->format(Format::A4)
                ->landscape()
                ->download("{$filename}.pdf")
                ->toResponse(request()),
        };
    }
}
