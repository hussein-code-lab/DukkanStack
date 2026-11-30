<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class CustomerOrderStatsDTO
{
    public function __construct(
        public int $totalOrders,
        public int $activeOrders,
        public Money $totalSpent,
    ) {}
}
