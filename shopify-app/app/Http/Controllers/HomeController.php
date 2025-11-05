<?php

namespace App\Http\Controllers;

use App\Services\ShopifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Osiset\ShopifyApp\Contracts\ShopModel as IShopModel;

class HomeController extends Controller
{
    public function index(Request $request, ShopifyService $shopifyService)
    {
        // Redirect to Filament products page with query parameters
        $queryParams = [];
        if ($request->has('after')) {
            $queryParams['after'] = $request->query('after');
        }
        
        return redirect()->route('filament.shopify.pages.products', $queryParams);
    }

    public function progress()
    {
        return view('progress');
    }
    
}

