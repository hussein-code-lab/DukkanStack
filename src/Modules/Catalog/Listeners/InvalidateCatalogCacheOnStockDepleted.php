<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Listeners;

use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Events\StockDepleted;

final readonly class InvalidateCatalogCacheOnStockDepleted
{
    public function __construct(
        private CatalogCacheManager $cacheManager,
    ) {}

    public function handle(StockDepleted $event): void
    {
        $this->cacheManager->flush();
    }
}
