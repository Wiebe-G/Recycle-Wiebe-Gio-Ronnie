<?php

use App\Http\Controllers\BidController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ListingController::class, 'home'])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
    Route::get('listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('listings', [ListingController::class, 'store'])->middleware('throttle:listings')->name('listings.store');
    Route::get('listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');
    Route::get('listings/{listing}/edit', [ListingController::class, 'edit'])->whereNumber('listing')->name('listings.edit');
    Route::put('listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->middleware('throttle:listings')->name('listings.update');
    Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->whereNumber('listing')->name('listings.destroy');
    Route::post('listings/{listing}/bids', [BidController::class, 'store'])->whereNumber('listing')->middleware('throttle:bids')->name('bids.store');
    Route::post('listings/{listing}/bids/{bid}/accept', [BidController::class, 'accept'])->whereNumber(['listing', 'bid'])->scopeBindings()->name('bids.accept');
    Route::post('listings/{listing}/report', [ReportController::class, 'store'])->whereNumber('listing')->middleware('throttle:reports')->name('reports.store');

    Route::get('transactions', [TransactionController::class, 'index'])->name('transactions.index');
});

// Medewerker (Giovanni)
Route::middleware(['auth', 'role:medewerker'])->prefix('medewerker')->name('medewerker.')->group(function () {
    Route::inertia('/', 'medewerker/dashboard')->name('dashboard');
});

// Beheerder (Wiebe)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::inertia('/', 'admin/dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
