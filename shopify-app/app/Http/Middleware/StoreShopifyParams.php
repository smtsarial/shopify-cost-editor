<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StoreShopifyParams
{
    public function handle(Request $request, Closure $next): Response
    {
        // Save Shopify query params to cookies
        if ($request->has(['host', 'shop'])) {
            cookie()->queue('shopify_host', $request->get('host'), 60 * 24 * 7);
            cookie()->queue('shopify_shop', $request->get('shop'), 60 * 24 * 7);
        }

        // Restore them if missing
        if (!$request->has('host') && $request->cookies->has('shopify_host')) {
            $request->merge([
                'host' => $request->cookie('shopify_host'),
                'shop' => $request->cookie('shopify_shop'),
            ]);
        }

        return $next($request);
    }
}
