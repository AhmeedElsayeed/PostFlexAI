<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopifyController;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth'])->prefix('shopify')->name('shopify.')->group(function () {
    Route::get('/connect', [ShopifyController::class, 'connect'])->name('connect');
    Route::get('/callback', [ShopifyController::class, 'callback'])->name('callback');
});
