<?php

use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FreshHarvest — foundation routes
|--------------------------------------------------------------------------
|
| Public registration is closed: staff accounts are created by an admin
| from the Users page. Fruit shop modules add their routes here when they
| are built per the project prompt.
|
*/

Route::view('/', 'home')->name('home');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'can:dashboard.view'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/settings', [SettingsController::class, 'edit'])
            ->middleware('can:settings.view')
            ->name('settings.edit');
        Route::put('/settings', [SettingsController::class, 'update'])
            ->middleware('can:settings.update')
            ->name('settings.update');

        // Phase 3: Categories + Products (products.* permissions cover both)
        Route::get('/categories', [CategoryController::class, 'index'])->middleware('can:products.view')->name('categories.index');
        Route::get('/categories/create', [CategoryController::class, 'create'])->middleware('can:products.create')->name('categories.create');
        Route::post('/categories', [CategoryController::class, 'store'])->middleware('can:products.create')->name('categories.store');
        Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->middleware('can:products.update')->name('categories.edit');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->middleware('can:products.update')->name('categories.update');
        Route::patch('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->middleware('can:products.update')->name('categories.toggle-active');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->middleware('can:products.delete')->name('categories.destroy');

        Route::get('/products', [ProductController::class, 'index'])->middleware('can:products.view')->name('products.index');
        Route::get('/products/create', [ProductController::class, 'create'])->middleware('can:products.create')->name('products.create');
        Route::post('/products', [ProductController::class, 'store'])->middleware('can:products.create')->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->middleware('can:products.update')->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->middleware('can:products.update')->name('products.update');
        Route::patch('/products/{product}/toggle-active', [ProductController::class, 'toggleActive'])->middleware('can:products.update')->name('products.toggle-active');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('can:products.delete')->name('products.destroy');

        Route::get('/users', [UserController::class, 'index'])
            ->middleware('can:users.view')
            ->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])
            ->middleware('can:users.create')
            ->name('users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('can:users.create')
            ->name('users.store');
        Route::patch('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])
            ->middleware('can:users.update')
            ->name('users.toggle-active');
    });
});

require __DIR__.'/auth.php';
