<?php

declare(strict_types=1);

use DukkanStack\Modules\Catalog\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/products', [ProductController::class, 'index'])->name('catalog.products.index');
Route::get('/products/{slug}', [ProductController::class, 'show'])->name('catalog.products.show');
