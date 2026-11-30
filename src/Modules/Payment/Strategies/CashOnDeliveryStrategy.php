<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Strategies;

use DukkanStack\Modules\Payment\Contracts\PaymentGatewayInterface;
use DukkanStack\Modules\Payment\DTOs\PaymentInitiationDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentRequestDTO;
use Illuminate\Support\Str;

final readonly class CashOnDeliveryStrategy implements PaymentGatewayInterface
{
    public function identifier(): string
    {
        return 'cod';
    }

    public function initiatePayment(PaymentRequestDTO $request): PaymentInitiationDTO
    {
        $providerReference = sprintf('COD-%s-%s', $request->orderNumber, strtoupper(Str::random(6)));

        return new PaymentInitiationDTO(
            gateway: $this->identifier(),
            providerReference: $providerReference,
            checkoutUrl: null,
            requiresRedirect: false,
            markOrderReadyForProcessing: true,
            metadata: [
                'collection_method' => 'cash_on_delivery',
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        return false;
    }
}
