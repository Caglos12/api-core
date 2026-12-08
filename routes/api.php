<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API versionada
|--------------------------------------------------------------------------
| Cada versión vive en su propio archivo (routes/api/v{n}.php), con sus
| controladores en App\Http\Controllers\Api\V{n} y recursos en Resources\V{n}.
| Para una v2: Route::prefix('v2')->name('api.v2.')->group(base_path('routes/api/v2.php'));
*/

Route::prefix('v1')
    ->name('api.v1.')
    ->group(base_path('routes/api/v1.php'));
