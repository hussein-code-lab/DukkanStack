<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Providers;

use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\Listeners\InvalidateCatalogCacheOnStockDepleted;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Catalog\Observers\CatalogCacheObserver;
use DukkanStack\Modules\Catalog\Services\CatalogReadService;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Events\StockDepleted;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class CatalogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CatalogCacheManager::class);
        $this->app->bind(CatalogReadContract::class, CatalogReadService::class);
    }

    public function boot(): void
    {
        Category::observe(CatalogCacheObserver::class);
        Product::observe(CatalogCacheObserver::class);
        ProductVariant::observe(CatalogCacheObserver::class);

        Event::listen(StockDepleted::class, InvalidateCatalogCacheOnStockDepleted::class);
    }
}
