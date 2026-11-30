<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Actions;

use DukkanStack\Modules\Cart\Exceptions\InvalidCouponException;
use DukkanStack\Modules\Cart\Models\Coupon;
use Illuminate\Support\Facades\DB;

final readonly class ConsumeCouponAction
{
    public function handle(string $code): void
    {
        $normalizedCode = strtoupper(trim($code));

        DB::transaction(static function () use ($normalizedCode): void {
            $coupon = Coupon::query()
                ->where('code', $normalizedCode)
                ->lockForUpdate()
                ->first();

            if ($coupon === null || ! $coupon->is_active) {
                throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] is no longer valid.', $normalizedCode));
            }

            if ($coupon->expires_at !== null && $coupon->expires_at->isPast()) {
                throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] has expired.', $normalizedCode));
            }

            if ($coupon->max_uses !== null && $coupon->used_count >= $coupon->max_uses) {
                throw new InvalidCouponException($normalizedCode, sprintf('Coupon [%s] has reached its maximum usage limit.', $normalizedCode));
            }

            $coupon->used_count += 1;
            $coupon->save();
        });
    }
}
