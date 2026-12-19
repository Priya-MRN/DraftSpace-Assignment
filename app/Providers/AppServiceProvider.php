<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fail loudly on N+1 queries and silently dropped attributes while developing.
        Model::shouldBeStrict(! $this->app->isProduction());

        // The host terminates TLS in front of the container.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
