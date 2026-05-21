<?php

declare(strict_types=1);

namespace Domain\Order\Providers;

use Domain\Driver\Contracts\DriverDiscoveryContract;
use Domain\Order\Contracts\OrderAssignmentContract;
use Domain\Order\Contracts\OrderQueryContract;
use Domain\Order\Services\OrderAssignmentService;
use Domain\Order\Services\OrderQueryService;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class OrderDomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(
            OrderAssignmentContract::class,
            fn (Application $app) => new OrderAssignmentService(
                $app->make('db')->connection(),
                $app->make(DriverDiscoveryContract::class),
            ),
        );

        $this->app->singleton(OrderQueryContract::class, fn () => new OrderQueryService());
    }
}
