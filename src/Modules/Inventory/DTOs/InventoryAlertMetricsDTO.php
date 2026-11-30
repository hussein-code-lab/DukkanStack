<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\DTOs;

final readonly class InventoryAlertMetricsDTO
{
    public function __construct(
        public int $lowStockCount,
        public int $outOfStockCount,
        public int $totalSkusCount,
    ) {}
}
