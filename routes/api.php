<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\{
    ListingController,
    BusStopController,
    CategoryController,
    RouteController
};

Route::prefix('v1')->group(function () {
    // Endpoints publics
    Route::get('/listings', [ListingController::class, 'index']);
    Route::get('/listings/{listing}', [ListingController::class, 'show']);
    Route::post('/listings/search', [ListingController::class, 'search']);
    
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/bus-stops', [BusStopController::class, 'index']);
    Route::get('/bus-stops/{busStop}', [BusStopController::class, 'show']);
    Route::get('/routes', [RouteController::class, 'index']);
    
    // Endpoints authentifiés
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/listings', [ListingController::class, 'store']);
        Route::put('/listings/{listing}', [ListingController::class, 'update']);
        Route::delete('/listings/{listing}', [ListingController::class, 'destroy']);
        
        Route::post('/listings/{listing}/reserve', [ListingController::class, 'reserve']);
        Route::post('/listings/{listing}/favorite', [ListingController::class, 'favorite']);
    });
});