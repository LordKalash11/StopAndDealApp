<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{
    ListingController,
    MapController,
    DashboardController,
    MessageController,
    FavoriteController,
    ReviewController,
    ProfileController,
    CategoryController,
    BusStopController
};

// Pages publiques
Route::get('/', function () {
    return redirect()->route('listings.index');
});

Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');
Route::get('/listings/search', [ListingController::class, 'search'])->name('listings.search');
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

Route::get('/map', [MapController::class, 'index'])->name('map.index');
Route::get('/categories/{category:slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/stops/{busStop}', [BusStopController::class, 'show'])->name('stops.show');

// Profils publics
Route::get('/users/{user}', [ProfileController::class, 'show'])->name('users.show');
Route::get('/users/{user}/reviews', [ReviewController::class, 'userReviews'])->name('users.reviews');

// Routes authentifiées
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/listings', [DashboardController::class, 'myListings'])->name('dashboard.listings');
    Route::get('/dashboard/purchases', [DashboardController::class, 'myPurchases'])->name('dashboard.purchases');
    Route::get('/dashboard/favorites', [DashboardController::class, 'favorites'])->name('dashboard.favorites');

    // Gestion des annonces
    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    
    // Actions sur les annonces
    Route::post('/listings/{listing}/publish', [ListingController::class, 'publish'])->name('listings.publish');
    Route::post('/listings/{listing}/reserve', [ListingController::class, 'reserve'])->name('listings.reserve');
    Route::post('/listings/{listing}/cancel-reservation', [ListingController::class, 'cancelReservation'])->name('listings.cancel-reservation');
    Route::post('/listings/{listing}/mark-as-sold', [ListingController::class, 'markAsSold'])->name('listings.mark-as-sold');

    // Favoris
    Route::post('/listings/{listing}/favorite', [FavoriteController::class, 'store'])->name('favorites.store');
    Route::delete('/listings/{listing}/favorite', [FavoriteController::class, 'destroy'])->name('favorites.destroy');
    Route::get('/listings/{listing}/favorite/check', [FavoriteController::class, 'check'])->name('favorites.check');

    // Messages
    Route::get('/messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/messages/listing/{listing}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('/messages/listing/{listing}', [MessageController::class, 'store'])->name('messages.store');
    Route::delete('/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
    Route::post('/messages/mark-all-read', [MessageController::class, 'markAllAsRead'])->name('messages.mark-all-read');

    // Avis
    Route::get('/listings/{listing}/review', [ReviewController::class, 'create'])->name('reviews.create');
    Route::post('/listings/{listing}/review', [ReviewController::class, 'store'])->name('reviews.store');

    // Profil
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Routes AJAX
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/api/map/listings', [MapController::class, 'listings'])->name('api.map.listings');
    Route::get('/api/map/stops', [MapController::class, 'stops'])->name('api.map.stops');
});

require __DIR__.'/auth.php';