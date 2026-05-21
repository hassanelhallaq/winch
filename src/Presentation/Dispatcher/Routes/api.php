<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Presentation\Dispatcher\Controllers\DriverController;
use Presentation\Dispatcher\Controllers\OrderController;

Route::get('/orders/active', [OrderController::class, 'active'])
    ->name('orders.active');

Route::post('/orders/{id}/assign', [OrderController::class, 'assign'])
    ->whereNumber('id')
    ->name('orders.assign');

Route::get('/drivers/{id}/orders', [DriverController::class, 'orders'])
    ->whereNumber('id')
    ->name('drivers.orders');
