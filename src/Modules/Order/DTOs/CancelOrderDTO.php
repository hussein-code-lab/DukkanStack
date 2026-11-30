<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\DTOs;

final readonly class CancelOrderDTO
{
    public function __construct(
        public string $orderId,
        public ?int $actorUserId,
        public string $reason,
    ) {}
}
