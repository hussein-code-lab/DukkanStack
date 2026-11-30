<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Providers;

use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use DukkanStack\Modules\Shipping\Contracts\ShippingProviderInterface;
use DukkanStack\Modules\Shipping\Events\ShipmentDispatched;
use DukkanStack\Modules\Shipping\Factories\ShippingProviderFactory;
use DukkanStack\Modules\Shipping\Listeners\SendShipmentTrackingNotification;
use DukkanStack\Modules\Shipping\Services\ShippingService;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class ShippingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/shipping.php', 'shipping');

        $this->app->bind(ShippingProviderFactory::class, static function (Container $container): ShippingProviderFactory {
            $configuredProviders = config('shipping.providers', []);

            /** @var array<string, class-string<ShippingProviderInterface>> $providers */
            $providers = is_array($configuredProviders) ? $configuredProviders : [];

            return new ShippingProviderFactory($container, $providers);
        });

        $this->app->bind(ShippingContract::class, ShippingService::class);
    }

    public function boot(): void
    {
        Event::listen(ShipmentDispatched::class, SendShipmentTrackingNotification::class);
    }
}
