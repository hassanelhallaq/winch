<?php

use App\Providers\AppServiceProvider;
use Domain\Driver\Providers\DriverDomainServiceProvider;
use Domain\Order\Providers\OrderDomainServiceProvider;
use Presentation\Dispatcher\Providers\DispatcherServiceProvider;

return [
    AppServiceProvider::class,
    DriverDomainServiceProvider::class,
    OrderDomainServiceProvider::class,
    DispatcherServiceProvider::class,
];
