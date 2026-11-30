<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

use DukkanStack\Modules\Cart\Enums\CouponType;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class AppliedCouponDTO
{
    public function __construct(
        public string $code,
        public CouponType $type,
        public int $value,
        public Money $discountAmount,
    ) {}
}
