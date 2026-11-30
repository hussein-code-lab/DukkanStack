<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\DTOs\ApplyCouponDTO;
use DukkanStack\Modules\Cart\DTOs\CartSummaryDTO;
use DukkanStack\Modules\Cart\Exceptions\InvalidCouponException;
use DukkanStack\Modules\Cart\Models\Coupon;
use DukkanStack\Modules\Cart\Pipelines\CartPricingPipeline;
use DukkanStack\Shared\ValueObjects\Money;
use Illuminate\Support\Facades\DB;

final readonly class ApplyCouponToCartAction
{
    public function __construct(
        private ResolveCartAction $resolveCart,
        private CartPricingPipeline $pricingPipeline,
    ) {}

    public function handle(ApplyCouponDTO $dto): CartSummaryDTO
    {
        $normalizedCode = strtoupper(trim($dto->code));

        if ($normalizedCode === '') {
            throw new InvalidCouponException('', 'Coupon code cannot be empty.');
        }

        $coupon = Coupon::query()->where('code', $normalizedCode)->first();

        if ($coupon === null) {
            throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] does not exist.', $normalizedCode));
        }

        if (! $coupon->is_active) {
            throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] is inactive.', $normalizedCode));
        }

        if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
            throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] has expired.', $normalizedCode));
        }

        if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
            throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] has reached its maximum usage limit.', $normalizedCode));
        }

        $cart = DB::transaction(function () use ($dto, $coupon, $normalizedCode) {
            $cart = $this->resolveCart->resolveOrCreate($dto->context, lockForUpdate: true);
            $cart->load('items');

            $currentSummary = $this->pricingPipeline->calculate($cart);

            if ($currentSummary->subtotal->isZero()) {
                throw new InvalidCouponException($normalizedCode, 'Cannot apply a coupon to an empty cart.');
            }

            if ($currentSummary->subtotal->amount < $coupon->min_order_amount) {
                $requiredMinimum = new Money($coupon->min_order_amount, $cart->currency);

                throw new InvalidCouponException(
                    $normalizedCode,
                    sprintf('Minimum cart subtotal of %s is required to apply coupon [%s].', $requiredMinimum->format(), $normalizedCode),
                );
            }

            $cart->coupon_code = $coupon->code;
            $cart->save();

            return $cart;
        });

        return $this->pricingPipeline->calculate($cart);
    }
}
