<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

final readonly class InitiatePaymentDTO
{
    public function __construct(
        public string $orderId,
        public string $gateway,
        public ?string $idempotencyKey = null,
        public ?int $actorUserId = null,
        public bool $enforceOwnership = false,
    ) {}
}
