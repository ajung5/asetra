<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Fail before RefreshDatabase can migrate a non-test database.
        if (! $app->runningUnitTests()
            || $app['config']->get('database.default') !== 'sqlite'
            || $app['config']->get('database.connections.sqlite.database') !== ':memory:'
            || filled($app['config']->get('database.connections.sqlite.url'))) {
            throw new \RuntimeException('Pengujian dihentikan: wajib APP_ENV=testing dan SQLite :memory:. Jalankan PHPUnit dengan phpunit.xml proyek ini.');
        }

        return $app;
    }
}
