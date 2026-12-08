<?php

declare(strict_types=1);

namespace App\Application\Shared\Reports;

/**
 * Reporte tabular independiente del formato (lo consume el exportador de Excel o PDF).
 */
final readonly class ReportDefinition
{
    /**
     * @param  list<string>  $headings
     * @param  list<list<scalar|null>>  $rows
     */
    public function __construct(
        public string $title,
        public string $filename,
        public array $headings,
        public array $rows,
    ) {}
}
