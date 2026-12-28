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
        // Di production (HTTPS), paksa semua URL yang di-generate memakai https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Cegah lazy loading diam-diam saat development agar N+1 query cepat ketahuan.
        // (Di production tidak diaktifkan supaya halaman tetap toleran.)
        Model::preventLazyLoading(! $this->app->isProduction() && ! $this->app->runningUnitTests());
    }
}
