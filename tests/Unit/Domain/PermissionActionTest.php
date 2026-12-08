<?php

use App\Domain\Permission\Enums\PermissionAction;

it('define exactamente las 7 acciones del sistema', function () {
    expect(PermissionAction::values())
        ->toBe(['list', 'view', 'create', 'update', 'delete', 'deactivate', 'export']);
});

it('construye el nombre del permiso con la key del módulo', function () {
    expect(PermissionAction::Create->permissionFor('users'))->toBe('users.create')
        ->and(PermissionAction::Export->permissionFor('inventory'))->toBe('inventory.export');
});

it('tiene etiqueta en español para cada acción', function (PermissionAction $action, string $label) {
    expect($action->label())->toBe($label);
})->with([
    [PermissionAction::List, 'Listar'],
    [PermissionAction::View, 'Ver'],
    [PermissionAction::Create, 'Crear'],
    [PermissionAction::Update, 'Editar'],
    [PermissionAction::Delete, 'Eliminar'],
    [PermissionAction::Deactivate, 'Desactivar'],
    [PermissionAction::Export, 'Exportar'],
]);
