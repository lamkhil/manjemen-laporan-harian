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
        //jika bukan localhost force https
        if (str_contains(config('app.url'), 'localhost') === false) {
            \URL::forceScheme('https');
        }
    }
}
