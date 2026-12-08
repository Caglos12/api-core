<?php

it('genera el documento OpenAPI de la v1', function () {
    config(['api.docs_public' => true]);

    $this->get('/docs/api.json')
        ->assertOk()
        ->assertJsonPath('info.version', config('scramble.info.version'))
        ->assertJsonStructure(['openapi', 'paths' => ['/auth/login', '/users', '/roles', '/modules']]);
});

it('oculta la documentación si no es pública fuera de local', function () {
    config(['api.docs_public' => false]);

    $this->get('/docs/api')->assertForbidden();
});
