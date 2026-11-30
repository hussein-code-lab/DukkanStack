<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

final readonly class PaymentInitiationDTO
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $gateway,
        public string $providerReference,
        public ?string $checkoutUrl,
        public bool $requiresRedirect,
        public bool $markOrderReadyForProcessing,
        public array $metadata = [],
    ) {}
}
