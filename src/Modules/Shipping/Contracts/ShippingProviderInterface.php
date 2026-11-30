<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Contracts;

use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentRequestDTO;

interface ShippingProviderInterface
{
    public function identifier(): string;

    public function createShipment(ShipmentRequestDTO $request): ShipmentDTO;
}
