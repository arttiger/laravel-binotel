<?php

declare(strict_types=1);

namespace Binotel\Laravel\Tests;

use Binotel\Laravel\BinotelServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [BinotelServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('binotel.credentials.key', 'test-key');
        $app['config']->set('binotel.credentials.secret', 'test-secret');
        $app['config']->set('binotel.http.base_url', 'https://api.binotel.com/api/4.0/');
        $app['config']->set('binotel.webhooks.verify_ip', false);
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
    }
}
