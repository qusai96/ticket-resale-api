<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ResaleListingController;
use App\Http\Controllers\Api\ResalePurchaseController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

Route::get('/resale-listings', [ResaleListingController::class, 'index']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('/tickets/resell', [ResaleListingController::class, 'store']);
    Route::post('/resale-listings/{listing}/buy', [ResalePurchaseController::class, 'store'])
        ->middleware('throttle:purchase');
});
