<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Strategies;

use DukkanStack\Modules\Payment\Contracts\PaymentGatewayInterface;
use DukkanStack\Modules\Payment\DTOs\PaymentInitiationDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentRequestDTO;
use Illuminate\Support\Str;

final readonly class FawaterakGatewayStrategy implements PaymentGatewayInterface
{
    public function __construct(
        private string $baseUrl = 'https://app.fawaterk.com/pay',
        private string $webhookSecret = 'dukkanstack-fawaterak-secret',
    ) {}

    public function identifier(): string
    {
        return 'fawaterak';
    }

    public function initiatePayment(PaymentRequestDTO $request): PaymentInitiationDTO
    {
        $providerReference = 'FAW-'.strtoupper(Str::random(14));
        $checkoutUrl = rtrim($this->baseUrl, '/').'/'.$providerReference;

        return new PaymentInitiationDTO(
            gateway: $this->identifier(),
            providerReference: $providerReference,
            checkoutUrl: $checkoutUrl,
            requiresRedirect: true,
            markOrderReadyForProcessing: false,
            metadata: [
                'checkout_url' => $checkoutUrl,
                'customer_email' => $request->customerEmail,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhookSignature(array $payload, string $signature): bool
    {
        $trimmedSignature = trim($signature);

        if ($trimmedSignature === '' || $this->webhookSecret === '') {
            return false;
        }

        $expectedSignature = $this->signPayload($payload);

        return hash_equals($expectedSignature, $trimmedSignature);
    }

    /**
     * Compute deterministic HMAC-SHA256 signature over recursively key-sorted JSON payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function signPayload(array $payload): string
    {
        $canonical = $this->canonicalize($payload);
        $encoded = json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $encoded, $this->webhookSecret);
    }

    /**
     * @param  array<int|string, mixed>  $data
     * @return array<int|string, mixed>
     */
    private function canonicalize(array $data): array
    {
        if (! array_is_list($data)) {
            ksort($data);
        }

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->canonicalize($value);
            }
        }

        return $data;
    }
}
