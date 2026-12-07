<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Pagination\Paginator::useBootstrapFive();

        if (!app()->runningInConsole() || app()->runningUnitTests()) {
            \Illuminate\Support\Facades\DB::listen(function ($query) {
                app(\App\Services\DataSyncService::class)->captureQuery($query->sql, $query->bindings);
            });
        }
    }
}
