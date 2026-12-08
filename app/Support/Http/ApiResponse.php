<?php

declare(strict_types=1);

namespace App\Support\Http;

use Illuminate\Http\JsonResponse;

/**
 * Formato estándar de TODAS las respuestas de la API:
 *
 * Éxito: { "success": true,  "message": "...", "data": ..., ("meta"/"links" si pagina) }
 * Error: { "success": false, "message": "...", "code": "ERROR_CODE", "errors": {...}|null }
 *
 * Los recursos (JsonResource) agregan "success" y "message" con ->additional([...]).
 */
final class ApiResponse
{
    /**
     * Respuesta sin recurso (acciones, mensajes, estructuras calculadas).
     */
    public static function success(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        return new JsonResponse([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    /**
     * @param  array<string, mixed>|null  $errors
     * @param  array<string, mixed>|null  $context
     */
    public static function error(
        string $message,
        int $status,
        string $code,
        ?array $errors = null,
        ?array $context = null,
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'code' => $code,
            'errors' => $errors,
        ];

        if ($context !== null) {
            $payload['context'] = $context;
        }

        return new JsonResponse($payload, $status);
    }
}
