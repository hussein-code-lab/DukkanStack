<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\DTOs;

use DateTimeImmutable;
use DateTimeInterface;
use DukkanStack\Modules\Shipping\Enums\ShipmentStatus;
use DukkanStack\Modules\Shipping\Models\Shipment;

final readonly class ShipmentDTO
{
    /**
     * @param  array<string, mixed>  $recipientAddress
     */
    public function __construct(
        public string $id,
        public string $orderId,
        public string $orderNumber,
        public string $provider,
        public string $trackingNumber,
        public ShipmentStatus $status,
        public array $recipientAddress,
        public ?DateTimeImmutable $shippedAt,
    ) {}

    public static function fromModel(Shipment $shipment): self
    {
        return new self(
            id: $shipment->id,
            orderId: $shipment->order_id,
            orderNumber: $shipment->order_number,
            provider: $shipment->provider,
            trackingNumber: $shipment->tracking_number,
            status: $shipment->status,
            recipientAddress: $shipment->recipientAddressData(),
            shippedAt: self::toImmutable($shipment->shipped_at),
        );
    }

    private static function toImmutable(?DateTimeInterface $dateTime): ?DateTimeImmutable
    {
        return $dateTime !== null
            ? DateTimeImmutable::createFromInterface($dateTime)
            : null;
    }
}
