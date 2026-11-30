<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Contracts;

use DukkanStack\Modules\Payment\DTOs\PaymentInitiationDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentRequestDTO;

interface PaymentGatewayInterface
{
    public function identifier(): string;

    public function initiatePayment(PaymentRequestDTO $request): PaymentInitiationDTO;

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool;
}
