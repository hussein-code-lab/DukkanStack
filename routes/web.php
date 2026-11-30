<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatalogController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\CustomerAuthController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\LocaleController;
use App\Http\Controllers\Storefront\OrderTrackingController;
use Illuminate\Support\Facades\Route;

Route::name('storefront.')->group(static function (): void {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::post('/locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

    Route::middleware('guest')->group(static function (): void {
        Route::get('/login', [CustomerAuthController::class, 'showLogin'])->name('auth.login');
        Route::post('/login', [CustomerAuthController::class, 'login'])->name('auth.login.store');
        Route::get('/register', [CustomerAuthController::class, 'showRegister'])->name('auth.register');
        Route::post('/register', [CustomerAuthController::class, 'register'])->name('auth.register.store');
    });

    Route::middleware('auth')->group(static function (): void {
        Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('auth.logout');
        Route::get('/account', [AccountController::class, 'index'])->name('account.index');
        Route::patch('/account', [AccountController::class, 'update'])->name('account.update');
        Route::get('/account/orders', [AccountController::class, 'orders'])->name('account.orders');
    });

    Route::get('/products', [CatalogController::class, 'index'])->name('products.index');
    Route::get('/products/{slug}', [CatalogController::class, 'show'])->name('products.show');

    Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
    Route::post('/cart/items', [CartController::class, 'addItem'])->name('cart.items.store');
    Route::patch('/cart/items/{sku}', [CartController::class, 'updateItem'])->name('cart.items.update');
    Route::delete('/cart/items/{sku}', [CartController::class, 'removeItem'])->name('cart.items.destroy');
    Route::post('/cart/coupon', [CartController::class, 'applyCoupon'])->name('cart.coupon.apply');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');

    Route::get('/orders/lookup', [OrderTrackingController::class, 'lookup'])->name('orders.lookup');
    Route::get('/orders/{id}', [OrderTrackingController::class, 'show'])->whereUuid('id')->name('orders.show');
    Route::post('/orders/{id}/demo-pay', [OrderTrackingController::class, 'simulateDemoPayment'])->whereUuid('id')->name('orders.demo-pay');
    Route::post('/orders/{id}/cancel', [OrderTrackingController::class, 'cancel'])->whereUuid('id')->name('orders.cancel');
});
