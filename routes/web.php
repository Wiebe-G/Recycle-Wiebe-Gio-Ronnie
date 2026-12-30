<?php

use App\Http\Controllers\AdminRouteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\Medewerker\KlantBalansController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ListingController::class, 'home'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
    Route::get('listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('listings', [ListingController::class, 'store'])->name('listings.store');
});

// Medewerker (Giovanni)
Route::middleware(['auth', 'role:medewerker'])->prefix('medewerker')->name('medewerker.')->group(function () {
    Route::inertia('/', 'medewerker/dashboard')->name('dashboard');
    Route::get('klantbalans', [KlantBalansController::class, 'index'])->name('balances');
    Route::get('klantbalans/{klant}/transacties', [KlantBalansController::class, 'transactions'])->name('balances.transactions');
});

// Beheerder (Wiebe)
Route::middleware(['auth', 'role:admin'])->prefix('/admin')->name('admin.')->group(function () {
    Route::inertia('/', 'admin/dashboard')->name('dashboard');
    Route::get('/users', [AdminRouteController::class, 'users'])
        ->name('users');
});

require __DIR__.'/settings.php';
