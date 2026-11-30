<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Providers;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Events\OrderPlaced;
use DukkanStack\Modules\Order\Listeners\SendOrderConfirmationNotification;
use DukkanStack\Modules\Order\Services\OrderService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class OrderServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(OrderContract::class, OrderService::class);
    }

    public function boot(): void
    {
        Event::listen(OrderPlaced::class, SendOrderConfirmationNotification::class);
    }
}
