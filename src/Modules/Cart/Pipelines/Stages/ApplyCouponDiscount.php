<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines\Stages;

use Closure;
use DateTimeImmutable;
use DukkanStack\Modules\Cart\DTOs\AppliedCouponDTO;
use DukkanStack\Modules\Cart\DTOs\CouponSnapshotDTO;
use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPayload;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class ApplyCouponDiscount
{
    /**
     * @param  Closure(CartPricingPayload): CartPricingPayload  $next
     */
    public function handle(CartPricingPayload $payload, Closure $next): CartPricingPayload
    {
        $coupon = $payload->coupon;

        if ($coupon === null || $payload->subtotal->isZero() || ! $this->isEligible($coupon, $payload->subtotal)) {
            $payload->discount = Money::zero($payload->currency);
            $payload->appliedCoupon = null;

            return $next($payload);
        }

        $rawDiscount = match ($coupon->type) {
            CouponType::Percentage => $payload->subtotal->multiply(min($coupon->value, 10000) / 10000),
            CouponType::Fixed => new Money($coupon->value, $payload->currency),
        };

        $clampedDiscountAmount = min($rawDiscount->amount, $payload->subtotal->amount);
        $discount = new Money($clampedDiscountAmount, $payload->currency);

        $payload->discount = $discount;
        $payload->appliedCoupon = new AppliedCouponDTO(
            code: $coupon->code,
            type: $coupon->type,
            value: $coupon->value,
            discountAmount: $discount,
        );

        return $next($payload);
    }

    private function isEligible(CouponSnapshotDTO $coupon, Money $subtotal): bool
    {
        if (! $coupon->isActive) {
            return false;
        }

        if ($coupon->expiresAt !== null && $coupon->expiresAt <= new DateTimeImmutable('now')) {
            return false;
        }

        if ($coupon->maxUses !== null && $coupon->usedCount >= $coupon->maxUses) {
            return false;
        }

        return $subtotal->amount >= $coupon->minOrderAmount;
    }
}
