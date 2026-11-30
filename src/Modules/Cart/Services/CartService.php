<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Services;

use DukkanStack\Modules\Cart\Actions\ClearCartAction;
use DukkanStack\Modules\Cart\Actions\ConsumeCouponAction;
use DukkanStack\Modules\Cart\Contracts\CartContract;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Exceptions\CartNotFoundException;
use DukkanStack\Modules\Cart\Models\Cart;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;

final readonly class CartService implements CartContract
{
    public function __construct(
        private CartPricingPipeline $pricingPipeline,
        private ClearCartAction $clearCartAction,
        private ConsumeCouponAction $consumeCouponAction,
    ) {}

    public function getCartSummary(string $cartId): CartSummaryDTO
    {
        $cart = Cart::query()
            ->with('items')
            ->whereKey($cartId)
            ->first();

        if ($cart === null) {
            throw new CartNotFoundException($cartId);
        }

        return $this->pricingPipeline->calculate($cart);
    }

    public function getCartSummaryForCheckout(string $cartId): CartSummaryDTO
    {
        $cart = Cart::query()
            ->whereKey($cartId)
            ->lockForUpdate()
            ->first();

        if ($cart === null) {
            throw new CartNotFoundException($cartId);
        }

        $cart->load('items');

        return $this->pricingPipeline->calculate($cart);
    }

    public function consumeCoupon(string $code): void
    {
        $this->consumeCouponAction->handle($code);
    }

    public function clearCart(string $cartId): void
    {
        $this->clearCartAction->handle($cartId);
    }
}
