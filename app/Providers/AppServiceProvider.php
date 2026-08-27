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
        $minutes = (int) env('SANCTUM_TOKEN_EXPIRATION', 480);
        config(['sanctum.expiration' => $minutes > 0 ? $minutes : 480]);
    }
}
