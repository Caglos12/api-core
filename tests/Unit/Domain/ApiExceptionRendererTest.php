<?php

use App\Domain\Module\Exceptions\ModuleHasChildrenException;
use App\Domain\Role\Exceptions\RoleInUseException;
use App\Support\Http\ApiExceptionRenderer;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

function renderApi(Throwable $e): array
{
    $response = (new ApiExceptionRenderer)($e, Request::create('/api/v1/test'));

    return [$response->getStatusCode(), $response->getData(true)];
}

it('estandariza errores de validación', function () {
    [$status, $body] = renderApi(ValidationException::withMessages(['email' => 'Requerido']));

    expect($status)->toBe(422)
        ->and($body)->toMatchArray(['success' => false, 'code' => 'VALIDATION_ERROR'])
        ->and($body['errors'])->toHaveKey('email');
});

it('estandariza no autenticado', function () {
    [$status, $body] = renderApi(new AuthenticationException);

    expect($status)->toBe(401)->and($body['code'])->toBe('UNAUTHENTICATED');
});

it('estandariza no encontrado', function () {
    [$status, $body] = renderApi(new NotFoundHttpException);

    expect($status)->toBe(404)->and($body['code'])->toBe('NOT_FOUND');
});

it('usa el status y código de las excepciones de dominio', function () {
    [$status, $body] = renderApi(new ModuleHasChildrenException);
    expect($status)->toBe(409)->and($body['code'])->toBe('MODULE_HAS_CHILDREN');

    [$status, $body] = renderApi(new RoleInUseException(3));
    expect($status)->toBe(409)->and($body['context'])->toBe(['users_count' => 3]);
});

it('oculta el detalle de errores 500 sin debug', function () {
    config(['app.debug' => false]);

    [$status, $body] = renderApi(new RuntimeException('secreto'));

    expect($status)->toBe(500)
        ->and($body['message'])->toBe('Error interno del servidor.')
        ->and($body)->not->toHaveKey('context');
});

it('no intercepta rutas que no son de la API', function () {
    $request = Request::create('/docs/api');

    expect((new ApiExceptionRenderer)(new RuntimeException, $request))->toBeNull();
});
