<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('geo', fn (Request $request) =>
            Limit::perMinute(40)->by($request->user()?->id ?: $request->ip())
        );

        RateLimiter::for('geo-detalle', fn (Request $request) =>
            Limit::perMinute(15)->by($request->user()?->id ?: $request->ip())
        );
    }
}