<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Factories;

use DukkanStack\Modules\Shipping\Contracts\ShippingProviderInterface;
use DukkanStack\Modules\Shipping\Exceptions\UnsupportedShippingProviderException;
use Illuminate\Contracts\Container\Container;

final readonly class ShippingProviderFactory
{
    /**
     * @param  array<string, class-string<ShippingProviderInterface>>  $providers
     */
    public function __construct(
        private Container $container,
        private array $providers = [],
    ) {}

    public function make(string $provider): ShippingProviderInterface
    {
        $normalized = strtolower(trim($provider));
        $strategyClass = $this->providers[$normalized] ?? null;

        if ($strategyClass === null) {
            throw new UnsupportedShippingProviderException($normalized);
        }

        /** @var ShippingProviderInterface $resolved */
        $resolved = $this->container->make($strategyClass);

        return $resolved;
    }
}
