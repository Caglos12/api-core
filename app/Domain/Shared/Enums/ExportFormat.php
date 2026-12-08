<?php

declare(strict_types=1);

namespace App\Domain\Shared\Enums;

enum ExportFormat: string
{
    /** Excel */
    case Xlsx = 'xlsx';
    /** PDF */
    case Pdf = 'pdf';
}
