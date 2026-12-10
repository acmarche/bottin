<?php

declare(strict_types=1);

use App\Http\Controllers\Api\LegacyBottinController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ShopController;
use App\Http\Middleware\VerifyApiToken;
use Illuminate\Support\Facades\Route;

Route::middleware([VerifyApiToken::class, 'throttle:60,1'])->prefix('bottin')->group(function (): void {
    Route::get('fiches', [LegacyBottinController::class, 'fiches']);
    Route::get('fiches/category/{category}', [LegacyBottinController::class, 'fichesByCategory']);
    Route::get('fiche/{shop}', [LegacyBottinController::class, 'ficheById']);
    Route::get('fichebyslugname/{shop}', [LegacyBottinController::class, 'ficheBySlug']);
});

Route::middleware([VerifyApiToken::class.':'.VerifyApiToken::STRICT, 'throttle:60,1', 'cache.headers:private;no_cache;etag'])->prefix('v1')->name('api.v1.')->group(function (): void {
    Route::get('shops', [ShopController::class, 'index'])->name('shops.index');
    Route::get('shops/{shop}', [ShopController::class, 'show'])->whereNumber('shop')->name('shops.show');
    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('categories/{category}', [CategoryController::class, 'show'])->whereNumber('category')->name('categories.show');
});
