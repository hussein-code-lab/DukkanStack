<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

final readonly class ProcessWebhookDTO
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public string $gateway,
        public string $eventId,
        public string $providerReference,
        public string $status,
        public string $signature,
        public array $payload,
    ) {}
}
