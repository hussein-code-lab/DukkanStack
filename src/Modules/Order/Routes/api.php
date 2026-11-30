<?php

declare(strict_types=1);

use DukkanStack\Modules\Order\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::prefix('orders')->name('orders.')->group(static function (): void {
    Route::post('/', [OrderController::class, 'store'])->name('store');
    Route::get('/{id}', [OrderController::class, 'show'])->whereUuid('id')->name('show');
    Route::post('/{id}/cancel', [OrderController::class, 'cancel'])->whereUuid('id')->name('cancel');
});
