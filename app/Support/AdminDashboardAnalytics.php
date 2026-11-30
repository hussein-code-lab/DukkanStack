<?php

declare(strict_types=1);

namespace App\Support;

use App\Support\DTOs\AdminDashboardMetricsDTO;
use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Identity\Contracts\IdentityContract;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;

final readonly class AdminDashboardAnalytics
{
    public function __construct(
        private OrderContract $orders,
        private InventoryContract $inventory,
        private CatalogReadContract $catalog,
        private ShippingContract $shipping,
        private IdentityContract $identity,
    ) {}

    public function snapshot(int $trendDays = 7): AdminDashboardMetricsDTO
    {
        return new AdminDashboardMetricsDTO(
            orders: $this->orders->getOrderDashboardMetrics($trendDays),
            inventory: $this->inventory->getInventoryAlertMetrics(),
            catalog: $this->catalog->getCatalogMetrics(),
            shipments: $this->shipping->getShipmentMetrics(),
            registeredCustomersCount: $this->identity->getCustomerCount(),
        );
    }
}
