<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class CartSummaryDTO
{
    /**
     * @param  list<CartItemDTO>  $items
     */
    public function __construct(
        public string $cartId,
        public ?int $userId,
        public ?string $guestToken,
        public array $items,
        public int $totalQuantity,
        public Money $subtotal,
        public Money $discount,
        public Money $tax,
        public Money $shippingFee,
        public Money $total,
        public ?AppliedCouponDTO $appliedCoupon,
    ) {}
}
