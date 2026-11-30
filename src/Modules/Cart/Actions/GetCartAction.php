<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;

final readonly class GetCartAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CartPricingPipeline $pricingPipeline,
    ) {}

    public function handle(CartContextDTO $context): CartSummaryDTO
    {
        $cart = $this->resolveCart->resolveOrCreate($context);
        $cart->load('items');

        return $this->pricingPipeline->calculate($cart);
    }
}
