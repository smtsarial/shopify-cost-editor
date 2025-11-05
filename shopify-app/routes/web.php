<?php

use App\Http\Controllers\AuthenticationController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Features;

// Protected Shopify App Routes
// Note: Root route '/' is now handled by Filament panel
Route::middleware(['verify.shopify'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home'); // Moved to Filament panel
    Route::get('/setup-progress', [HomeController::class, 'progress']);
  
}); 
// Route::get('/', [AuthenticationController::class, 'authenticate'])
//     ->name('home');

// // Shopify authentication route
// // Shopify redirects here after OAuth flow with query parameters
// Route::get('/authenticate', [AuthenticationController::class, 'authenticate'])
//     ->name('authenticate');

require __DIR__.'/settings.php';
