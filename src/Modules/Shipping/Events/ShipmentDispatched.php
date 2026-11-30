<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Events;

use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class ShipmentDispatched implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public ShipmentDTO $shipment,
    ) {}
}
