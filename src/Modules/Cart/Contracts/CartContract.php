<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Contracts;

use DukkanStack\Modules\Cart\DTOs\AddCartItemDTO;
use DukkanStack\Modules\Cart\DTOs\ApplyCouponDTO;
use DukkanStack\Modules\Cart\DTOs\CartContextDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\DTOs\UpdateCartItemDTO;

interface CartContract
{
    /**
     * Retrieve the fully calculated, immutable cart summary by cart UUID.
     */
    public function getCartSummary(string $cartId): CartSummaryDTO;

    /**
     * Retrieve or initialize the cart summary for a user/guest session context.
     */
    public function getCartForContext(CartContextDTO $context): CartSummaryDTO;

    /**
     * Add or increment a SKU in the cart after catalog and stock verification.
     */
    public function addItem(AddCartItemDTO $dto): CartSummaryDTO;

    /**
     * Update the quantity of an existing SKU in the cart.
     */
    public function updateItemQuantity(UpdateCartItemDTO $dto): CartSummaryDTO;

    /**
     * Remove a SKU from the cart.
     */
    public function removeItem(CartContextDTO $context, string $sku): CartSummaryDTO;

    /**
     * Validate and apply a promotional coupon code to the cart.
     */
    public function applyCoupon(ApplyCouponDTO $dto): CartSummaryDTO;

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

    /**
     * Atomically merge an anonymous session cart into an authenticated customer's cart.
     */
    public function mergeGuestCartIntoUser(?string $guestToken, int $userId): CartSummaryDTO;
}
