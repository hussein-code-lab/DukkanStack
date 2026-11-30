<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

use DateTimeInterface;
use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Modules\Cart\Models\Coupon;

final readonly class CouponSnapshotDTO
{
    public function __construct(
        public string $code,
        public CouponType $type,
        public int $value,
        public int $minOrderAmount = 0,
        public ?int $maxUses = null,
        public int $usedCount = 0,
        public ?DateTimeInterface $expiresAt = null,
        public bool $isActive = true,
    ) {}

    public static function fromModel(Coupon $coupon): self
    {
        return new self(
            code: $coupon->code,
            type: $coupon->type,
            value: $coupon->value,
            minOrderAmount: $coupon->min_order_amount,
            maxUses: $coupon->max_uses,
            usedCount: $coupon->used_count,
            expiresAt: $coupon->expires_at,
            isActive: $coupon->is_active,
        );
    }
}
