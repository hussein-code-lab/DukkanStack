<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Providers;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Services\OrderService;
use Illuminate\Support\ServiceProvider;

class OrderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderContract::class, OrderService::class);
    }
}
