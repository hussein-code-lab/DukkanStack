<?php

declare(strict_types=1);

use DukkanStack\Modules\Payment\Http\Controllers\PaymentController;
use DukkanStack\Modules\Payment\Http\Controllers\PaymentWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('payments')->name('payments.')->group(static function (): void {
    Route::post('/initiate', [PaymentController::class, 'initiate'])->name('initiate');
    Route::post('/webhooks/{gateway}', [PaymentWebhookController::class, 'handle'])->name('webhooks.handle');
});
