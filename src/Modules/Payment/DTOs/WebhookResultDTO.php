<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

final readonly class WebhookResultDTO
{
    public function __construct(
        public string $eventId,
        public string $gateway,
        public bool $duplicate,
        public ?PaymentDTO $payment = null,
    ) {}
}
