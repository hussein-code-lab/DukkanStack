<?php

declare(strict_types=1);

namespace App\Support\DTOs;

use DukkanStack\Modules\Catalog\DTOs\CatalogMetricsDTO;
use DukkanStack\Modules\Inventory\DTOs\InventoryAlertMetricsDTO;
use DukkanStack\Modules\Order\DTOs\OrderDashboardMetricsDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentMetricsDTO;

final readonly class AdminDashboardMetricsDTO
{
    public function __construct(
        public OrderDashboardMetricsDTO $orders,
        public InventoryAlertMetricsDTO $inventory,
        public CatalogMetricsDTO $catalog,
        public ShipmentMetricsDTO $shipments,
        public int $registeredCustomersCount,
    ) {}
}
