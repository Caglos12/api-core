<?php

use App\Application\Module\DTOs\CreateModuleData;
use App\Application\Module\DTOs\UpdateModuleData;
use App\Application\Module\UseCases\CreateModuleUseCase;
use App\Application\Module\UseCases\DeleteModuleUseCase;
use App\Application\Module\UseCases\ExportModulesUseCase;
use App\Application\Module\UseCases\GetModuleTreeUseCase;
use App\Application\Module\UseCases\ListModulesUseCase;
use App\Application\Module\UseCases\ToggleModuleStatusUseCase;
use App\Application\Module\UseCases\UpdateModuleUseCase;
use App\Domain\Module\Exceptions\InvalidModuleParentException;
use App\Domain\Module\Exceptions\ModuleHasChildrenException;
use App\Domain\Shared\Enums\ExportFormat;
use App\Infrastructure\Persistence\Models\Module;
use App\Infrastructure\Persistence\Models\Permission;
use Spatie\LaravelPdf\Facades\Pdf;

beforeEach(fn () => seedSystem());

it('ListModulesUseCase pagina módulos', function () {
    expect(app(ListModulesUseCase::class)->execute(50)->total())->toBe(6);
});

it('CreateModuleUseCase genera los 7 permisos del módulo', function () {
    $module = app(CreateModuleUseCase::class)->execute(new CreateModuleData(key: 'inventory', name: 'Inventario'));

    expect($module->permissions->pluck('name')->sort()->values()->all())->toBe([
        'inventory.create',
        'inventory.deactivate',
        'inventory.delete',
        'inventory.export',
        'inventory.list',
        'inventory.update',
        'inventory.view',
    ]);
});

it('UpdateModuleUseCase actualiza y mueve de padre', function () {
    $parent = Module::query()->where('key', 'audit')->first();
    $module = Module::factory()->create();

    $updated = app(UpdateModuleUseCase::class)->execute($module, UpdateModuleData::from(['name' => 'Otro', 'parent_id' => $parent->id]));

    expect($updated->name)->toBe('Otro')->and($updated->parent_id)->toBe($parent->id);
});

it('UpdateModuleUseCase evita ciclos en el árbol', function () {
    $security = Module::query()->where('key', 'security')->first();
    $users = Module::query()->where('key', 'users')->first();

    app(UpdateModuleUseCase::class)->execute($security, UpdateModuleData::from(['parent_id' => $users->id]));
})->throws(InvalidModuleParentException::class);

it('DeleteModuleUseCase elimina el módulo y sus permisos', function () {
    $module = Module::factory()->create();

    app(DeleteModuleUseCase::class)->execute($module);

    expect(Module::query()->find($module->id))->toBeNull()
        ->and(Permission::query()->where('module_id', $module->id)->count())->toBe(0);
});

it('DeleteModuleUseCase no elimina módulos con hijos', function () {
    app(DeleteModuleUseCase::class)->execute(Module::query()->where('key', 'security')->first());
})->throws(ModuleHasChildrenException::class);

it('ToggleModuleStatusUseCase cambia el estado', function () {
    $module = Module::factory()->create();

    expect(app(ToggleModuleStatusUseCase::class)->execute($module, false)->is_active)->toBeFalse();
});

it('GetModuleTreeUseCase arma el árbol completo', function () {
    $tree = app(GetModuleTreeUseCase::class)->execute();

    expect(array_column($tree, 'key'))->toBe(['security', 'audit', 'employees'])
        ->and(array_column($tree[0]['children'], 'key'))->toBe(['users', 'roles', 'modules']);
});

it('ExportModulesUseCase genera el PDF', function () {
    Pdf::fake();

    app(ExportModulesUseCase::class)->execute(ExportFormat::Pdf);

    Pdf::assertRespondedWithPdf(fn ($pdf) => $pdf->viewName === 'reports.table'
        && $pdf->isDownload()
        && $pdf->contains('Reporte de módulos'));
});
