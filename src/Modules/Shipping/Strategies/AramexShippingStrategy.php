<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Strategies;

use DateTimeImmutable;
use DukkanStack\Modules\Shipping\Contracts\ShippingProviderInterface;
use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentRequestDTO;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use Illuminate\Support\Str;

final readonly class AramexShippingStrategy implements ShippingProviderInterface
{
    public function identifier(): string
    {
        return 'aramex';
    }

    public function createShipment(ShipmentRequestDTO $request): ShipmentDTO
    {
        return new ShipmentDTO(
            id: $request->shipmentId,
            orderId: $request->orderId,
            orderNumber: $request->orderNumber,
            provider: $this->identifier(),
            trackingNumber: 'ARAMEX-EG-'.strtoupper(Str::random(10)),
            status: ShipmentStatus::LabelCreated,
            recipientAddress: $request->recipientAddress,
            shippedAt: new DateTimeImmutable('now'),
        );
    }
}
