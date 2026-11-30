<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\DTOs;

use DateTimeImmutable;
use DateTimeInterface;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Modules\Payment\Models\Payment;
use DukkanStack\Shared\ValueObjects\Money;

final readonly class PaymentDTO
{
    /**
     * @param  array<string, mixed>  $metadata
     */
    public function __construct(
        public string $id,
        public string $orderId,
        public string $orderNumber,
        public string $gateway,
        public PaymentStatus $status,
        public Money $amount,
        public ?string $providerReference,
        public ?string $checkoutUrl,
        public ?string $idempotencyKey,
        public array $metadata,
        public ?DateTimeImmutable $paidAt,
        public bool $idempotentReplay = false,
    ) {}

    public static function fromModel(Payment $payment, bool $idempotentReplay = false): self
    {
        $metadata = $payment->metadataPayload();
        $checkoutUrl = isset($metadata['checkout_url']) && is_string($metadata['checkout_url'])
            ? $metadata['checkout_url']
            : null;

        return new self(
            id: $payment->id,
            orderId: $payment->order_id,
            orderNumber: $payment->order_number,
            gateway: $payment->gateway,
            status: $payment->status,
            amount: $payment->money(),
            providerReference: $payment->provider_reference,
            checkoutUrl: $checkoutUrl,
            idempotencyKey: $payment->idempotency_key,
            metadata: $metadata,
            paidAt: self::toImmutable($payment->paid_at),
            idempotentReplay: $idempotentReplay,
        );
    }

    private static function toImmutable(?DateTimeInterface $dateTime): ?DateTimeImmutable
    {
        return $dateTime !== null
            ? DateTimeImmutable::createFromInterface($dateTime)
            : null;
    }
}
