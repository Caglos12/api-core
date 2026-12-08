<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Tamaño de página desde ?per_page=, acotado por config('api.pagination'). */
    protected function perPage(Request $request): int
    {
        $default = (int) config('api.pagination.per_page', 15);
        $max = (int) config('api.pagination.max_per_page', 100);

        return max(1, min($max, $request->integer('per_page', $default)));
    }
}
