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
        $helperFiles = glob(app_path('Http/Helpers').'/*.php');

        foreach ($helperFiles as $helperFile) {
            require_once $helperFile;
        }
    }
}
