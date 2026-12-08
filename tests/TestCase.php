<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Spatie\Permission\PermissionRegistrar;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->make(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Olvida el usuario cacheado por los guards entre requests con tokens reales. */
    protected function resetAuth(): static
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }
}
