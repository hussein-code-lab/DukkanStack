<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

final readonly class DailyOrderTrendPointDTO
{
    public function __construct(
        public string $date,
        public string $label,
        public float $revenueMajor,
        public int $ordersCount,
    ) {}
}
