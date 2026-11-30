<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\DTOs;

final readonly class ShipmentRequestDTO
{
    /**
     * @param  array<string, mixed>  $recipientAddress
     */
    public function __construct(
        public string $shipmentId,
        public string $orderId,
        public string $orderNumber,
        public string $customerEmail,
        public string $customerPhone,
        public array $recipientAddress,
    ) {}
}
