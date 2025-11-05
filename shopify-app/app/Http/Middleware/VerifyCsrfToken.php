<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * Determine if the request should pass through CSRF verification.
     * 
     * For Shopify apps, CSRF is disabled as Shopify handles authentication
     * through its own mechanisms (session tokens, webhooks, etc.)
     *
     * @param  \Illuminate\Http\Request  $request
     * @return bool
     */
    protected function shouldPassThrough($request): bool
    {
        // Disable CSRF for all routes - Shopify app doesn't need CSRF protection
        return true;
    }
}

