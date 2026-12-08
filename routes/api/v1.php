<?php

use App\Domain\Auth\Contracts\TokenServiceInterface;
use App\Http\Controllers\Api\V1\ActivityLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\EmployeeController;
use App\Http\Controllers\Api\V1\ModuleController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\RolePermissionController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserPermissionController;
use Illuminate\Support\Facades\Route;

$access = 'abilities:'.TokenServiceInterface::ABILITY_ACCESS;
$refresh = 'abilities:'.TokenServiceInterface::ABILITY_REFRESH;

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/
Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function () use ($access, $refresh) {
    Route::post('login', 'login')->middleware('throttle:login')->name('login');

    // Solo acepta el REFRESH token
    Route::post('refresh', 'refresh')->middleware(['auth:sanctum', $refresh, 'throttle:refresh'])->name('refresh');

    // Solo aceptan el ACCESS token
    Route::middleware(['auth:sanctum', $access, 'active'])->group(function () {
        Route::post('logout', 'logout')->name('logout');
        Route::post('logout-all', 'logoutAll')->name('logout-all');
        Route::get('me', 'me')->name('me');
        Route::get('menu', 'menu')->name('menu');
    });
});

/*
|--------------------------------------------------------------------------
| Mi perfil (cualquier usuario autenticado y activo, sin permisos de módulo)
|--------------------------------------------------------------------------
*/
Route::prefix('profile')->name('profile.')->controller(ProfileController::class)
    ->middleware(['auth:sanctum', $access, 'active'])
    ->group(function () {
        Route::get('/', 'show')->name('show');
        Route::put('/', 'update')->name('update');
        Route::put('password', 'password')->middleware('throttle:password')->name('password');
    });

/*
|--------------------------------------------------------------------------
| Rutas protegidas (access token + usuario activo + permiso por acción)
|--------------------------------------------------------------------------
| Permiso = "{modulo}.{accion}" con acciones: list, view, create, update,
| delete, deactivate, export.
*/
Route::middleware(['auth:sanctum', $access, 'active'])->group(function () {

    // ----- Usuarios -------------------------------------------------------
    Route::prefix('users')->name('users.')->controller(UserController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:users.list')->name('index');
        Route::get('export', 'export')->middleware('permission:users.export')->name('export');
        Route::post('/', 'store')->middleware('permission:users.create')->name('store');
        Route::get('{user}', 'show')->middleware('permission:users.view')->name('show');
        Route::match(['put', 'patch'], '{user}', 'update')->middleware('permission:users.update')->name('update');
        Route::delete('{user}', 'destroy')->middleware('permission:users.delete')->name('destroy');
        Route::patch('{user}/status', 'updateStatus')->middleware('permission:users.deactivate')->name('status');
    });

    // ----- Empleados -----------------------------------------------------
    Route::prefix('employees')->name('employees.')->controller(EmployeeController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:employees.list')->name('index');
        Route::get('export', 'export')->middleware('permission:employees.export')->name('export');
        Route::post('/', 'store')->middleware('permission:employees.create')->name('store');
        Route::get('{employee}', 'show')->whereNumber('employee')->middleware('permission:employees.view')->name('show');
        Route::match(['put', 'patch'], '{employee}', 'update')->whereNumber('employee')->middleware('permission:employees.update')->name('update');
        Route::delete('{employee}', 'destroy')->whereNumber('employee')->middleware('permission:employees.delete')->name('destroy');
        Route::patch('{employee}/status', 'updateStatus')->whereNumber('employee')->middleware('permission:employees.deactivate')->name('status');
    });

    Route::prefix('users/{user}/permissions')->name('users.permissions.')->controller(UserPermissionController::class)->group(function () {
        Route::get('/', 'show')->middleware('permission:users.view')->name('show');
        Route::put('/', 'update')->middleware('permission:users.update')->name('update');
        Route::delete('/', 'destroy')->middleware('permission:users.update')->name('reset');
    });

    // ----- Perfiles (roles) -----------------------------------------------
    Route::prefix('roles')->name('roles.')->controller(RoleController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:roles.list')->name('index');
        Route::get('export', 'export')->middleware('permission:roles.export')->name('export');
        Route::post('/', 'store')->middleware('permission:roles.create')->name('store');
        Route::get('{role}', 'show')->middleware('permission:roles.view')->name('show');
        Route::match(['put', 'patch'], '{role}', 'update')->middleware('permission:roles.update')->name('update');
        Route::delete('{role}', 'destroy')->middleware('permission:roles.delete')->name('destroy');
        Route::patch('{role}/status', 'updateStatus')->middleware('permission:roles.deactivate')->name('status');
    });

    Route::prefix('roles/{role}/permissions')->name('roles.permissions.')->controller(RolePermissionController::class)->group(function () {
        Route::get('/', 'show')->middleware('permission:roles.view')->name('show');
        Route::put('/', 'update')->middleware('permission:roles.update')->name('update');
    });

    // ----- Módulos (menú) -------------------------------------------------
    Route::prefix('modules')->name('modules.')->controller(ModuleController::class)->group(function () {
        Route::get('/', 'index')->middleware('permission:modules.list')->name('index');
        Route::get('tree', 'tree')->middleware('permission:modules.list')->name('tree');
        Route::get('export', 'export')->middleware('permission:modules.export')->name('export');
        Route::post('/', 'store')->middleware('permission:modules.create')->name('store');
        Route::get('{module}', 'show')->middleware('permission:modules.view')->name('show');
        Route::match(['put', 'patch'], '{module}', 'update')->middleware('permission:modules.update')->name('update');
        Route::delete('{module}', 'destroy')->middleware('permission:modules.delete')->name('destroy');
        Route::patch('{module}/status', 'updateStatus')->middleware('permission:modules.deactivate')->name('status');
    });

    // ----- Catálogos / auditoría ------------------------------------------
    Route::get('permissions/actions', [PermissionController::class, 'actions'])->name('permissions.actions');
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->middleware('permission:audit.list')->name('activity-logs.index');
    Route::get('activity-logs/{activity}', [ActivityLogController::class, 'show'])->whereNumber('activity')->middleware('permission:audit.view')->name('activity-logs.show');
});
