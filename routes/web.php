<?php

use App\Http\Controllers\AI\AiController;
use App\Http\Controllers\AI\ImageController;
use App\Http\Controllers\AI\TemplateController;
use App\Http\Controllers\AI\TextController;
use App\Http\Controllers\AI\UsageController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\BundleController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DescriptionImageController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductTypeController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Web\BrandCatalogController;
use App\Http\Controllers\Web\BundleCatalogController;
use App\Http\Controllers\Web\CartController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CategoryCatalogController;
use App\Http\Controllers\Web\CheckoutController;
use App\Http\Controllers\Web\HomeController;
use App\Http\Controllers\Web\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalogo', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalogo/{product:slug}', [CatalogController::class, 'show'])->name('catalog.show');
Route::get('/categorias/{category:slug}', [CategoryCatalogController::class, 'index'])->name('category.index');
Route::get('/marcas/{brand:slug}', [BrandCatalogController::class, 'index'])->name('brand.index');
Route::get('/combos', [BundleCatalogController::class, 'index'])->name('bundles.index');
Route::get('/combos/{bundle:slug}', [BundleCatalogController::class, 'show'])->name('bundles.show');

Route::get('/buscar', SearchController::class)->middleware('throttle:30,1')->name('search');

Route::get('/pedido', [CheckoutController::class, 'index'])->name('checkout');

Route::middleware('throttle:60,1')->group(function () {
    Route::get('/carrito/productos', [CartController::class, 'resolveProducts'])->name('carrito.productos');
    Route::get('/carrito/bundles', [CartController::class, 'resolveBundles'])->name('carrito.bundles');
    Route::get('/pedido/cupon', [CouponController::class, 'check'])->name('checkout.coupon');
    Route::get('/pedido/cliente', [CheckoutController::class, 'lookupCustomer'])->name('checkout.customer')->middleware('throttle:10,1');
    Route::post('/pedido/cliente', [CheckoutController::class, 'storeCustomer'])->name('checkout.customer.store');
    Route::post('/pedido/cliente/verificar', [CheckoutController::class, 'verifyCustomer'])->name('checkout.customer.verify')->middleware('throttle:10,1');
    Route::post('/pedido', [CheckoutController::class, 'storeOrder'])->name('checkout.order.store')->middleware('throttle:10,1');
});

Route::get('/nosotros', fn () => Inertia\Inertia::render('web/About'))->name('about');

Route::middleware('guest')->group(function () {
    Route::get('/admin', [AuthController::class, 'create'])->name('admin');
    Route::post('/admin', [AuthController::class, 'store'])->name('admin.store');

    Route::get('/register-admin', [RegisterController::class, 'create'])->name('register-admin');
    Route::post('/register-admin', [RegisterController::class, 'store'])->name('register-admin.store')->middleware('throttle:5,1');

    Route::get('/recuperar-contrasena', [ForgotPasswordController::class, 'create'])->name('password.forgot');
    Route::post('/recuperar-contrasena', [ForgotPasswordController::class, 'store'])->name('password.forgot.store')->middleware('throttle:5,1');
    Route::get('/restablecer-contrasena/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
    Route::post('/restablecer-contrasena', [ResetPasswordController::class, 'store'])->name('password.reset.store')->middleware('throttle:5,1');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::middleware('can:brands.read')->group(function () {
        Route::get('/marcas', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/marcas', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/marcas/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::patch('/marcas/{brand}/estado', [BrandController::class, 'updateStatus'])->name('brands.updateStatus');
        Route::delete('/marcas/{brand}', [BrandController::class, 'destroy'])->name('brands.destroy');
    });

    Route::middleware('can:categories.read')->group(function () {
        Route::get('/categorias', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categorias', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categorias/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::patch('/categorias/{category}/estado', [CategoryController::class, 'updateStatus'])->name('categories.updateStatus');
        Route::delete('/categorias/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('can:types.read')->group(function () {
        Route::get('/tipos-producto', [ProductTypeController::class, 'index'])->name('product-types.index');
        Route::post('/tipos-producto', [ProductTypeController::class, 'store'])->name('product-types.store');
        Route::put('/tipos-producto/{productType}', [ProductTypeController::class, 'update'])->name('product-types.update');
        Route::delete('/tipos-producto/{productType}', [ProductTypeController::class, 'destroy'])->name('product-types.destroy');
    });

    Route::middleware('can:customers.read')->group(function () {
        Route::get('/clientes', [CustomerController::class, 'index'])->name('customers.index');
        Route::post('/clientes', [CustomerController::class, 'store'])->name('customers.store');
        Route::put('/clientes/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::patch('/clientes/{customer}/estado', [CustomerController::class, 'updateStatus'])->name('customers.updateStatus');
        Route::delete('/clientes/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
    });

    Route::middleware('can:products.read')->group(function () {
        Route::get('/productos', [ProductController::class, 'index'])->name('products.index');
        Route::post('/productos', [ProductController::class, 'store'])->name('products.store');
        Route::put('/productos/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::patch('/productos/{product}/disponibilidad', [ProductController::class, 'updateAvailability'])->name('products.updateAvailability');
        Route::delete('/productos/{product}', [ProductController::class, 'destroy'])->name('products.destroy');
    });

    Route::middleware('can:schedule.read')->group(function () {
        Route::get('/horario', [ScheduleController::class, 'index'])->name('schedules.index');
        Route::put('/horario', [ScheduleController::class, 'update'])->name('schedules.update');
        Route::post('/horario/cierres', [ScheduleController::class, 'storeClosure'])->name('schedules.closures.store');
        Route::put('/horario/cierres/{closedPeriod}', [ScheduleController::class, 'updateClosure'])->name('schedules.closures.update');
        Route::delete('/horario/cierres/{closedPeriod}', [ScheduleController::class, 'destroyClosure'])->name('schedules.closures.destroy');
    });

    Route::middleware('can:roles.read')->group(function () {
        Route::get('/usuarios/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/usuarios/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/usuarios/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/usuarios/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });

    Route::middleware('can:users.read')->group(function () {
        Route::get('/usuarios', [UserController::class, 'index'])->name('users.index');
        Route::post('/usuarios', [UserController::class, 'store'])->name('users.store');
        Route::put('/usuarios/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/usuarios/{user}/estado', [UserController::class, 'updateStatus'])->name('users.updateStatus');
        Route::patch('/usuarios/{user}/notificaciones', [UserController::class, 'updateOrderNotifications'])->name('users.updateOrderNotifications');
        Route::delete('/usuarios/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('can:orders.read')->group(function () {
        Route::get('/pedidos', [OrderController::class, 'index'])->name('orders.index');
        Route::post('/pedidos', [OrderController::class, 'store'])->name('orders.store');
        Route::put('/pedidos/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::patch('/pedidos/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::patch('/pedidos/{order}/fulfill', [OrderController::class, 'fulfill'])->name('orders.fulfill');
        Route::patch('/pedidos/{order}/payment', [OrderController::class, 'updatePayment'])->name('orders.updatePayment');
        Route::patch('/pedidos/{order}/activate', [OrderController::class, 'activate'])->name('orders.activate');
        Route::delete('/pedidos/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    });

    Route::middleware('can:bundles.read')->group(function () {
        Route::get('/combos', [BundleController::class, 'index'])->name('bundles.index');
        Route::post('/combos', [BundleController::class, 'store'])->name('bundles.store');
        Route::put('/combos/{bundle}', [BundleController::class, 'update'])->name('bundles.update');
        Route::patch('/combos/{bundle}/estado', [BundleController::class, 'updateStatus'])->name('bundles.updateStatus');
        Route::delete('/combos/{bundle}', [BundleController::class, 'destroy'])->name('bundles.destroy');
    });

    Route::middleware('can:coupons.read')->group(function () {
        Route::get('/cupones', [CouponController::class, 'index'])->name('coupons.index');
        Route::post('/cupones', [CouponController::class, 'store'])->name('coupons.store');
        Route::put('/cupones/{coupon}', [CouponController::class, 'update'])->name('coupons.update');
        Route::patch('/cupones/{coupon}/estado', [CouponController::class, 'updateStatus'])->name('coupons.updateStatus');
        Route::delete('/cupones/{coupon}', [CouponController::class, 'destroy'])->name('coupons.destroy');
    });

    Route::middleware('can:ai.access')->group(function () {
        Route::get('/ia', [AiController::class, 'index'])->name('ai.index');
        Route::get('/ia/config', [AiController::class, 'config'])->name('ai.config');
        Route::get('/ia/uso', [UsageController::class, 'index'])->middleware('can:ai.usage.read')->name('ai.usage.index');
        Route::get('/ia/templates', [TemplateController::class, 'index'])->name('ai.templates.index');
        Route::post('/ia/templates', [TemplateController::class, 'store'])->middleware('can:ai.templates.create')->name('ai.templates.store');
        Route::put('/ia/templates/{template}', [TemplateController::class, 'update'])->name('ai.templates.update');
        Route::delete('/ia/templates/{template}', [TemplateController::class, 'destroy'])->name('ai.templates.destroy');
    });
    Route::post('/ia/texto', [TextController::class, 'generate'])->middleware('can:ai.text.create')->name('ai.text.generate');
    Route::post('/ia/imagen', [ImageController::class, 'generate'])->middleware('can:ai.image.create')->name('ai.image.generate');

    Route::prefix('api')->name('api.')->group(function () {
        Route::get('/productos', [ProductController::class, 'list'])->name('products.list');
        Route::get('/productos/buscar', [ProductController::class, 'search'])->name('products.search');
        Route::get('/productos/{product}', [ProductController::class, 'show'])->name('products.show');
        Route::get('/combos/buscar', [BundleController::class, 'search'])->name('bundles.search');
        Route::get('/clientes/buscar', [CustomerController::class, 'search'])->name('customers.search');
        Route::get('/cupones/verificar', [CouponController::class, 'check'])->name('coupons.check');
        Route::post('/productos/{product}/imagenes-descripcion', [DescriptionImageController::class, 'storeProduct'])->name('products.description-images.store');
        Route::post('/combos/{bundle}/imagenes-descripcion', [DescriptionImageController::class, 'storeBundle'])->name('bundles.description-images.store');
    });
});

require __DIR__.'/settings.php';
