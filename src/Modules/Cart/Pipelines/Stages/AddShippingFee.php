<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines\Stages;

use Closure;
use DukkanStack\Modules\Cart\Pipelines\CartPricingConfig;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPayload;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class AddShippingFee
{
    public function __construct(
        private CartPricingConfig $config = new CartPricingConfig,
    ) {}

    /**
     * @param  Closure(CartPricingPayload): CartPricingPayload  $next
     */
    public function handle(CartPricingPayload $payload, Closure $next): CartPricingPayload
    {
        if ($payload->items === []) {
            $payload->shippingFee = Money::zero($payload->currency);

            return $next($payload);
        }

        $discountedSubtotal = $payload->discountedSubtotal();

        if ($discountedSubtotal->amount >= $this->config->freeShippingThresholdAmount) {
            $payload->shippingFee = Money::zero($payload->currency);
        } else {
            $payload->shippingFee = new Money($this->config->flatShippingFeeAmount, $payload->currency);
        }

        return $next($payload);
    }
}
