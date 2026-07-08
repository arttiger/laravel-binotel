<?php

declare(strict_types=1);

namespace Binotel\Laravel;

use Binotel\Laravel\Console\InstallCommand;
use Binotel\Laravel\Contracts\BinotelClient;
use Binotel\Laravel\Events\CallCompleted;
use Binotel\Laravel\Http\BinotelHttpClient;
use Binotel\Laravel\Http\Middleware\VerifyBinotelSource;
use Binotel\Laravel\Listeners\PersistCompletedCall;
use Illuminate\Contracts\Config\Repository as Config;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class BinotelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/binotel.php', 'binotel');

        $this->app->singleton(BinotelClient::class, concrete: static function (Application $app): BinotelClient {
            return new BinotelHttpClient(
                $app->make(HttpFactory::class),
                $app->make(Config::class),
                $app->make(LoggerInterface::class),
            );
        });

        $this->app->singleton(BinotelManager::class, concrete: static function (Application $app): BinotelManager {
            return new BinotelManager($app->make(BinotelClient::class));
        });

        $this->app->alias(BinotelManager::class, 'binotel');
    }

    public function boot(): void
    {
        $this->registerPublishing();
        $this->registerCommands();
        $this->registerWebhookRoutes();
        $this->registerListeners();
    }

    private function registerPublishing(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/binotel.php' => config_path(path: 'binotel.php'),
        ], 'binotel-config');

        $this->publishes([
            __DIR__.'/../database/migrations' => database_path(path: 'migrations'),
        ], 'binotel-migrations');

        $this->publishes([
            __DIR__.'/../resources/js' => resource_path(path: 'js/vendor/binotel'),
        ], 'binotel-js');

        $this->publishes([
            __DIR__.'/../resources/sounds' => public_path(path: 'vendor/binotel'),
        ], 'binotel-assets');
    }

    private function registerCommands(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                InstallCommand::class,
            ]);
        }
    }

    private function registerWebhookRoutes(): void
    {
        $config = $this->app->make(Config::class);

        if (! $config->get('binotel.webhooks.enabled', default: true)) {
            return;
        }

        /** @var Router $router */
        $router = $this->app->make(Router::class);

        $middleware = (array) $config->get('binotel.webhooks.middleware', default: ['api']);
        if ($config->get('binotel.webhooks.verify_ip', default: true)) {
            $middleware[] = VerifyBinotelSource::class;
        }

        Route::middleware($middleware)
            ->prefix((string) $config->get('binotel.webhooks.route_prefix', default: 'binotel/webhooks'))
            ->name((string) $config->get('binotel.webhooks.route_name', default: 'binotel.'))
            ->group(__DIR__.'/../routes/webhooks.php');
    }

    private function registerListeners(): void
    {
        $config = $this->app->make(Config::class);

        if (! $config->get('binotel.persistence.enabled', default: false)) {
            return;
        }

        /** @var Dispatcher $events */
        $events = $this->app->make(Dispatcher::class);
        $events->listen(CallCompleted::class, listener: PersistCompletedCall::class);
    }
}
