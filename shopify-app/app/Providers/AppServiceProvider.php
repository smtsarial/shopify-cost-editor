<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        // Force HTTPS in production or when explicitly enabled. This helps when
        // the app is behind a proxy / load balancer and must generate https URLs.
        $forceHttps = (bool) (env('APP_FORCE_HTTPS', false));
        $appUrl = (string) config('app.url');
        if ($forceHttps || str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
        }

        // Keep query parameters globally for Filament routes
    URL::defaults([
        'host' => request('host'),
        'shop' => request('shop'),
    ]);
    
        header_remove('X-Frame-Options');
        header('Content-Security-Policy: frame-ancestors https://admin.shopify.com https://*.myshopify.com;');
    }
}
