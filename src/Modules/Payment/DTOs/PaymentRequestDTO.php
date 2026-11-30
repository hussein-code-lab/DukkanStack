<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class PaymentRequestDTO
{
    public function __construct(
        public string $orderId,
        public string $orderNumber,
        public Money $amount,
        public string $customerEmail,
        public string $customerPhone,
    ) {}
}
