<?php

declare(strict_types=1);

namespace App\Http\Resources\V1;

use App\Application\Auth\DTOs\AuthResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property AuthResult $resource */
final class AuthTokenResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $tokens = $this->resource->tokens;

        return [
            'token_type' => $tokens->tokenType,
            /** Úselo en el header Authorization: Bearer {access_token} */
            'access_token' => $tokens->accessToken,
            'access_token_expires_at' => $tokens->accessTokenExpiresAt->toIso8601String(),
            /** Solo sirve para POST /auth/refresh */
            'refresh_token' => $tokens->refreshToken,
            'refresh_token_expires_at' => $tokens->refreshTokenExpiresAt->toIso8601String(),
            'user' => UserResource::make($this->resource->user),
        ];
    }
}
