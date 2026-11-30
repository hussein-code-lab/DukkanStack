<?php

declare(strict_types=1);

use DukkanStack\Modules\Cart\Http\Controllers\CartController;
use Illuminate\Support\Facades\Route;

Route::prefix('cart')->name('cart.')->group(static function (): void {
    Route::get('/', [CartController::class, 'show'])->name('show');
    Route::post('/items', [CartController::class, 'addItem'])->name('items.store');
    Route::patch('/items/{sku}', [CartController::class, 'updateItem'])->name('items.update');
    Route::delete('/items/{sku}', [CartController::class, 'removeItem'])->name('items.destroy');
    Route::post('/coupon', [CartController::class, 'applyCoupon'])->name('coupon.apply');
});
