<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Providers;

use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\Pipelines\CartPricingConfig;
use DukkanStack\Modules\Cart\Services\CartService;
use Illuminate\Support\ServiceProvider;

class CartServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/cart.php', 'cart');

        $this->app->bind(CartPricingConfig::class, static fn (): CartPricingConfig => CartPricingConfig::fromConfig());
        $this->app->bind(CartContract::class, CartService::class);
    }
}
