<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Observers;

use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use Illuminate\Database\Eloquent\Model;

final readonly class CatalogCacheObserver
{
    public function __construct(
        private CatalogCacheManager $cacheManager,
    ) {}

    public function saved(Model $model): void
    {
        $this->cacheManager->flush();
    }

    public function deleted(Model $model): void
    {
        $this->cacheManager->flush();
    }
}
