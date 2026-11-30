<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Providers;

use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\Services\InventoryService;
use Illuminate\Support\ServiceProvider;

class InventoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(InventoryContract::class, InventoryService::class);
    }
}
