<?php

declare(strict_types=1);

namespace Oblio\Oblio;

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Oblio\Oblio\Auth\CacheTokenStore;
use Oblio\Oblio\Auth\TokenStore;
use Oblio\Oblio\Console\Commands\OblioWebhooks;
use Oblio\Oblio\Console\Commands\OblioWebhooksCreate;
use Oblio\Oblio\Console\Commands\OblioWebhooksDelete;
use Override;

class OblioServiceProvider extends ServiceProvider
{
    #[Override]
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/oblio.php', 'oblio');

        $this->app->singleton(OblioManager::class);
        $this->app->singleton(Oblio::class);
        $this->app->alias(Oblio::class, OblioInterface::class);

        $this->app->bindIf(TokenStore::class, function (Application $app): TokenStore {
            $config = $app->make(Repository::class);
            $store = $config->get('oblio.token.cache_store');

            return new CacheTokenStore(
                $app->make(Factory::class),
                is_string($store) && $store !== '' ? $store : null,
                $app->make(OblioManager::class)->leeway(),
                $app->make(OblioManager::class)->tokenLockSeconds(),
            );
        });
    }

    public function boot(): void
    {
        $this->forgetDriversBetweenJobs();

        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/oblio.php' => config_path('oblio.php'),
        ], ['oblio', 'oblio-config']);

        $this->commands([
            OblioWebhooks::class,
            OblioWebhooksCreate::class,
            OblioWebhooksDelete::class,
        ]);
    }

    /**
     * Drop cached drivers between queued jobs, so no state set on the shared
     * instance leaks from one job to the next.
     */
    protected function forgetDriversBetweenJobs(): void
    {
        $forget = function (): void {
            if ($this->app->resolved(OblioManager::class)) {
                $this->app->make(OblioManager::class)->forgetDrivers();
            }
        };

        Event::listen(Looping::class, $forget);
    }
}
