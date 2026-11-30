<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\Services;

use DukkanStack\Modules\Shipping\Actions\CreateShipmentAction;
use DukkanStack\Modules\Shipping\Contracts\ShippingContract;
use DukkanStack\Modules\Shipping\DTOs\CreateShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentDTO;
use DukkanStack\Modules\Shipping\DTOs\ShipmentMetricsDTO;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use DukkanStack\Modules\Shipping\Models\Shipment;

final readonly class ShippingService implements ShippingContract
{
    public function __construct(
        private CreateShipmentAction $createShipmentAction,
    ) {}

    public function createShipment(CreateShipmentDTO $dto): ShipmentDTO
    {
        return $this->createShipmentAction->handle($dto);
    }

    public function findByOrderId(string $orderId): ?ShipmentDTO
    {
        $shipment = Shipment::query()
            ->where('order_id', $orderId)
            ->first();

        return $shipment !== null ? ShipmentDTO::fromModel($shipment) : null;
    }

    public function getShipmentMetrics(): ShipmentMetricsDTO
    {
        $activeStatuses = [
            ShipmentStatus::LabelCreated->value,
            ShipmentStatus::InTransit->value,
        ];

        $bostaActiveCount = Shipment::query()
            ->where('provider', 'bosta')
            ->whereIn('status', $activeStatuses)
            ->count();

        $aramexActiveCount = Shipment::query()
            ->where('provider', 'aramex')
            ->whereIn('status', $activeStatuses)
            ->count();

        $inTransitCount = Shipment::query()
            ->whereIn('status', $activeStatuses)
            ->count();

        $deliveredCount = Shipment::query()
            ->where('status', ShipmentStatus::Delivered->value)
            ->count();

        return new ShipmentMetricsDTO(
            inTransitCount: $inTransitCount,
            bostaActiveCount: $bostaActiveCount,
            aramexActiveCount: $aramexActiveCount,
            deliveredCount: $deliveredCount,
        );
    }
}
