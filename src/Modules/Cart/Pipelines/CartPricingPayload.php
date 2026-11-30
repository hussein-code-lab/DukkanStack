<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines;

use DukkanStack\Modules\Cart\DTOs\AppliedCouponDTO;
use DukkanStack\Modules\Cart\DTOs\CartItemDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\DTOs\CouponSnapshotDTO;
use DukkanStack\Shared\ValueObjects\Money;

final class CartPricingPayload
{
    /** @var list<CartItemDTO> */
    public array $items = [];

    public int $totalQuantity = 0;

    public Money $subtotal;

    public Money $discount;

    public Money $tax;

    public Money $shippingFee;

    public ?AppliedCouponDTO $appliedCoupon = null;

    /**
     * @param  list<CartItemPricingInput>  $inputs
     */
    public function __construct(
        public readonly string $cartId,
        public readonly ?int $userId,
        public readonly ?string $guestToken,
        public readonly string $currency,
        public readonly array $inputs,
        public readonly ?CouponSnapshotDTO $coupon = null,
    ) {
        $zero = Money::zero($this->currency);
        $this->subtotal = $zero;
        $this->discount = $zero;
        $this->tax = $zero;
        $this->shippingFee = $zero;
    }

    public function discountedSubtotal(): Money
    {
        if ($this->discount->amount >= $this->subtotal->amount) {
            return Money::zero($this->currency);
        }

        return $this->subtotal->subtract($this->discount);
    }

    public function toSummaryDTO(): CartSummaryDTO
    {
        $total = $this->discountedSubtotal()
            ->add($this->tax)
            ->add($this->shippingFee);

        return new CartSummaryDTO(
            cartId: $this->cartId,
            userId: $this->userId,
            guestToken: $this->guestToken,
            items: $this->items,
            totalQuantity: $this->totalQuantity,
            subtotal: $this->subtotal,
            discount: $this->discount,
            tax: $this->tax,
            shippingFee: $this->shippingFee,
            total: $total,
            appliedCoupon: $this->appliedCoupon,
        );
    }
}
