<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
        // Di belakang proxy Vercel, Laravel melihat request sebagai http,
        // sehingga route()/asset() menghasilkan URL http:// yang diblokir
        // browser sebagai mixed content di halaman https://.
        // Paksa https di production supaya semua URL konsisten.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
