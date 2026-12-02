<?php

namespace App\Providers;

use App\Support\DemoRoundStore;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DemoRoundStore::class, fn () => new DemoRoundStore(config('demo.rounds_database')));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
