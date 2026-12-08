<?php

declare(strict_types=1);

namespace App\Support\Http;

use App\Domain\Shared\Exceptions\DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Spatie\Permission\Exceptions\UnauthorizedException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/** Convierte cualquier excepción en una respuesta de error estandarizada (solo rutas api/*). */
final class ApiExceptionRenderer
{
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        $previous = $e->getPrevious();

        return match (true) {
            $e instanceof ValidationException => ApiResponse::error(
                'Los datos proporcionados no son válidos.',
                422,
                'VALIDATION_ERROR',
                $e->errors(),
            ),
            $e instanceof AuthenticationException => ApiResponse::error(
                'No autenticado. El token es inválido o expiró.',
                401,
                'UNAUTHENTICATED',
            ),
            $e instanceof MissingAbilityException, $previous instanceof MissingAbilityException => ApiResponse::error(
                'El token no tiene permitido acceder a este recurso.',
                403,
                'INVALID_TOKEN_ABILITY',
            ),
            $e instanceof UnauthorizedException,
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => ApiResponse::error(
                'No tiene permiso para realizar esta acción.',
                403,
                'FORBIDDEN',
            ),
            $e instanceof ModelNotFoundException,
            $previous instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => ApiResponse::error(
                'Recurso no encontrado.',
                404,
                'NOT_FOUND',
            ),
            $e instanceof MethodNotAllowedHttpException => ApiResponse::error(
                'Método HTTP no permitido para esta ruta.',
                405,
                'METHOD_NOT_ALLOWED',
            ),
            $e instanceof ThrottleRequestsException => ApiResponse::error(
                'Demasiadas solicitudes. Intente más tarde.',
                429,
                'TOO_MANY_REQUESTS',
            ),
            $e instanceof DomainException => ApiResponse::error(
                $e->getMessage(),
                $e->status(),
                $e->errorCode(),
                null,
                $e->details(),
            ),
            $e instanceof HttpExceptionInterface => ApiResponse::error(
                $e->getMessage() !== '' ? $e->getMessage() : 'Error HTTP.',
                $e->getStatusCode(),
                'HTTP_ERROR',
            ),
            default => $this->serverError($e),
        };
    }

    private function serverError(Throwable $e): JsonResponse
    {
        $debug = (bool) config('app.debug');

        return ApiResponse::error(
            $debug ? $e->getMessage() : 'Error interno del servidor.',
            500,
            'SERVER_ERROR',
            null,
            $debug ? ['exception' => $e::class, 'file' => $e->getFile(), 'line' => $e->getLine()] : null,
        );
    }
}
