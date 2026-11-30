<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\DTOs;

final readonly class ShipmentMetricsDTO
{
    public function __construct(
        public int $inTransitCount,
        public int $bostaActiveCount,
        public int $aramexActiveCount,
        public int $deliveredCount,
    ) {}
}
