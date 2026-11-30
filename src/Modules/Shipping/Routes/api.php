<?php

declare(strict_types=1);

use DukkanStack\Modules\Shipping\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
