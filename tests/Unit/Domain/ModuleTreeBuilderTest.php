<?php

use App\Application\Module\Support\ModuleTreeBuilder;
use App\Infrastructure\Persistence\Models\Module;

function fakeModule(int $id, ?int $parentId, string $key, int $order = 0): Module
{
    return (new Module)->forceFill([
        'id' => $id,
        'parent_id' => $parentId,
        'key' => $key,
        'name' => ucfirst($key),
        'icon' => null,
        'route' => "/{$key}",
        'order' => $order,
        'is_active' => true,
    ]);
}

beforeEach(function () {
    $this->modules = collect([
        fakeModule(1, null, 'security', 1),
        fakeModule(2, 1, 'users', 1),
        fakeModule(3, 1, 'roles', 2),
        fakeModule(4, null, 'audit', 2),
    ]);
});

it('arma el árbol padre → hijos', function () {
    $tree = (new ModuleTreeBuilder)->build($this->modules, fn () => ['list']);

    expect($tree)->toHaveCount(2)
        ->and($tree[0]['key'])->toBe('security')
        ->and(array_column($tree[0]['children'], 'key'))->toBe(['users', 'roles'])
        ->and($tree[1]['children'])->toBe([]);
});

it('poda módulos sin permiso "list" pero conserva padres con hijos visibles', function () {
    $tree = (new ModuleTreeBuilder)->build(
        $this->modules,
        fn (Module $m) => $m->key === 'users' ? ['list', 'view'] : [],
        pruneWithoutList: true,
    );

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['key'])->toBe('security')
        ->and($tree[0]['children'])->toHaveCount(1)
        ->and($tree[0]['children'][0]['permissions'])->toBe(['list', 'view']);
});

it('devuelve un árbol vacío si no hay permisos', function () {
    expect((new ModuleTreeBuilder)->build($this->modules, fn () => [], pruneWithoutList: true))->toBe([]);
});
