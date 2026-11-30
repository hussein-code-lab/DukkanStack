<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Contracts;

use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;

interface CartContract
{
    /**
     * Retrieve the fully calculated, immutable cart summary by cart UUID.
     */
    public function getCartSummary(string $cartId): CartSummaryDTO;

    /**
     * Lock the cart row for checkout inside an active transaction and return its summary.
     */
    public function getCartSummaryForCheckout(string $cartId): CartSummaryDTO;

    /**
     * Atomically verify and increment usage count for an applied coupon code.
     */
    public function consumeCoupon(string $code): void;

    /**
     * Clear all items and any applied coupon from the specified cart.
     */
    public function clearCart(string $cartId): void;
}
