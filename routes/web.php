<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\FreePatternsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LearnController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ReviewsController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::prefix('shop')->name('shop.')->controller(ShopController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/more', 'loadMore')->name('more');
    Route::get('/{code}', 'show')->name('show');
});

Route::get('/learn', [LearnController::class, 'index'])->name('learn.index');
Route::get('/free-patterns', [FreePatternsController::class, 'index'])->name('free-patterns.index');

Route::prefix('blog')->name('blog.')->controller(BlogController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('/{code}', 'show')->name('show');
});

Route::get('/reviews', [ReviewsController::class, 'index'])->name('reviews.index');

Route::get('/pages/{code}', [PageController::class, 'show'])->name('pages.show');
