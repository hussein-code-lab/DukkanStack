<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines\Stages;

use Closure;
use DukkanStack\Modules\Cart\Pipelines\CartPricingConfig;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPayload;

final readonly class CalculateVatTax
{
    public function __construct(
        private CartPricingConfig $config = new CartPricingConfig,
    ) {}

    /**
     * @param  Closure(CartPricingPayload): CartPricingPayload  $next
     */
    public function handle(CartPricingPayload $payload, Closure $next): CartPricingPayload
    {
        $payload->tax = $payload->discountedSubtotal()->multiply($this->config->vatRate);

        return $next($payload);
    }
}
