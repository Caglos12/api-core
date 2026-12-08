<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tokens (Sanctum)
    |--------------------------------------------------------------------------
    | Duración en MINUTOS. El access token se usa en cada request; el refresh
    | token solo en POST /api/v1/auth/refresh y se rota en cada uso.
    */
    'tokens' => [
        'access_ttl' => (int) env('ACCESS_TOKEN_TTL', 15),
        'refresh_ttl' => (int) env('REFRESH_TOKEN_TTL', 60 * 24 * 7),
    ],

    'pagination' => [
        'per_page' => (int) env('API_PER_PAGE', 15),
        'max_per_page' => (int) env('API_MAX_PER_PAGE', 100),
    ],

    /*
    | Documentación (Scramble). En APP_ENV=local siempre es visible; en otros
    | entornos solo si API_DOCS_PUBLIC=true.
    */
    'docs_public' => (bool) env('API_DOCS_PUBLIC', false),

    /*
    | Usuario administrador que crea el seeder.
    */
    'admin' => [
        'name' => env('ADMIN_NAME', 'Super Administrador'),
        'email' => env('ADMIN_EMAIL', 'admin@admin.com'),
        'password' => env('ADMIN_PASSWORD', 'Admin123*'),
    ],
];
