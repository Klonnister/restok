<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTypeController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::get('/marcas', [BrandController::class, 'index'])->name('brands.index');
    Route::post('/marcas', [BrandController::class, 'store'])->name('brands.store');
    Route::put('/marcas/{brand}', [BrandController::class, 'update'])->name('brands.update');
    Route::delete('/marcas/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');

    Route::get('/categorias', [CategoryController::class, 'index'])->name('categories.index');
    Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::get('/tipos-producto', [ProductTypeController::class, 'index'])->name('product-types.index');
    Route::post('/tipos-producto', [ProductTypeController::class, 'store'])->name('product-types.store');
    Route::put('/tipos-producto/{productType}', [ProductTypeController::class, 'update'])->name('product-types.update');
    Route::delete('/tipos-producto/{productType}', [ProductTypeController::class, 'destroy'])->name('product-types.destroy');

    Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
    Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
    Route::put('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/productos', [ProductController::class, 'list'])->name('products.list');
        Route::get('/productos/{product}', [ProductController::class, 'show'])->name('products.show');
    });
});

require __DIR__.'/settings.php';
