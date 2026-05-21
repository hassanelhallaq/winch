<?php


namespace Domain\Driver\Providers;

use Domain\Driver\Contracts\DriverDiscoveryContract;
use Domain\Driver\Services\DriverDiscoveryService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class DriverDomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            DriverDiscoveryContract::class,
            fn (Application $app) => new DriverDiscoveryService($app->make('db')->connection()),
        );
    }
}
