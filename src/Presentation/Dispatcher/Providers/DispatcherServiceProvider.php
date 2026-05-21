<?php


namespace Presentation\Dispatcher\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

final class DispatcherServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Route::middleware('api')
            ->prefix('api')
            ->group(__DIR__.'/../Routes/api.php');

        $this->loadViewsFrom(__DIR__.'/../Views', 'dispatcher');
    }
}
