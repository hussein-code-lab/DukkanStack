<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines;

final readonly class CartPricingConfig
{
    public function __construct(
        public string $defaultCurrency = 'EGP',
        public float $vatRate = 0.14,
        public int $flatShippingFeeAmount = 5000,
        public int $freeShippingThresholdAmount = 100000,
    ) {}

    public static function fromConfig(): self
    {
        $currency = config('cart.default_currency', 'EGP');
        $vatRate = config('cart.vat_rate', 0.14);
        $shippingFee = config('cart.flat_shipping_fee_amount', 5000);
        $freeThreshold = config('cart.free_shipping_threshold_amount', 100000);

        return new self(
            defaultCurrency: is_string($currency) && $currency !== '' ? $currency : 'EGP',
            vatRate: is_numeric($vatRate) ? max(0.0, (float) $vatRate) : 0.14,
            flatShippingFeeAmount: is_numeric($shippingFee) ? max(0, (int) $shippingFee) : 5000,
            freeShippingThresholdAmount: is_numeric($freeThreshold) ? max(0, (int) $freeThreshold) : 100000,
        );
    }
}
