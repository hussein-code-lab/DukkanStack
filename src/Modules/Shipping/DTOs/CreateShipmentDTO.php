<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Shipping\DTOs;

final readonly class CreateShipmentDTO
{
    public function __construct(
        public string $orderId,
        public string $provider,
    ) {}
}
