<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Contracts;

use DukkanStack\Modules\Shipping\DTOs\CreateShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentMetricsDTO;

interface ShippingContract
{
    public function createShipment(CreateShipmentDTO $dto): ShipmentDTO;

    public function findByOrderId(string $orderId): ?ShipmentDTO;

    public function getShipmentMetrics(): ShipmentMetricsDTO;
}
