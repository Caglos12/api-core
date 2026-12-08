<?php

declare(strict_types=1);

namespace App\Infrastructure\Reports;

use App\Application\Shared\Reports\ReportDefinition;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

final class ArrayReportExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private readonly ReportDefinition $report) {}

    public function array(): array
    {
        return $this->report->rows;
    }

    public function headings(): array
    {
        return $this->report->headings;
    }

    public function title(): string
    {
        return mb_substr($this->report->title, 0, 31);
    }

    /** @return array<int|string, array<string, mixed>> */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
