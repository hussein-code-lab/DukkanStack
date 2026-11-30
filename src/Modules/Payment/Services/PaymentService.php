<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Services;

use DukkanStack\Modules\Payment\Actions\InitiatePaymentAction;
use DukkanStack\Modules\Payment\Actions\ProcessPaymentWebhookAction;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use DukkanStack\Modules\Payment\DTOs\ProcessWebhookDTO;
use DukkanStack\Modules\Payment\DTOs\WebhookResultDTO;
use DukkanStack\Modules\Payment\Exceptions\PaymentNotAllowedException;
use DukkanStack\Modules\Payment\Exceptions\PaymentNotFoundException;
use DukkanStack\Modules\Payment\Models\Payment;
use DukkanStack\Modules\Payment\Strategies\FawaterakGatewayStrategy;
use Illuminate\Support\Str;

final readonly class PaymentService implements PaymentContract
{
    public function __construct(
        private InitiatePaymentAction $initiatePaymentAction,
        private ProcessPaymentWebhookAction $processWebhookAction,
        private FawaterakGatewayStrategy $fawaterakStrategy,
    ) {}

    public function initiatePayment(InitiatePaymentDTO $dto): PaymentDTO
    {
        return $this->initiatePaymentAction->handle($dto);
    }

    public function findLatestByOrderId(string $orderId): ?PaymentDTO
    {
        $payment = Payment::query()
            ->where('order_id', $orderId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        return $payment !== null ? PaymentDTO::fromModel($payment) : null;
    }

    /**
     * @param  list<string>  $orderIds
     * @return array<string, PaymentDTO>
     */
    public function getLatestByOrderIds(array $orderIds): array
    {
        if ($orderIds === []) {
            return [];
        }

        $uniqueOrderIds = array_values(array_unique($orderIds));

        $payments = Payment::query()
            ->whereIn('order_id', $uniqueOrderIds)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        $results = [];
        foreach ($payments as $payment) {
            if (! isset($results[$payment->order_id])) {
                $results[$payment->order_id] = PaymentDTO::fromModel($payment);
            }
        }

        return $results;
    }

    public function simulateFawaterakWebhookPayment(string $orderId): WebhookResultDTO
    {
        $payment = Payment::query()
            ->where('order_id', $orderId)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first();

        if ($payment === null || $payment->provider_reference === null) {
            throw new PaymentNotFoundException($orderId);
        }

        if ($payment->gateway !== 'fawaterak') {
            throw new PaymentNotAllowedException('Demo webhook simulation is only supported for Fawaterak payments.');
        }

        $payload = [
            'event_id' => 'evt_demo_'.Str::uuid()->toString(),
            'provider_reference' => $payment->provider_reference,
            'status' => 'paid',
        ];

        $signature = $this->fawaterakStrategy->signPayload($payload);

        return $this->processWebhookAction->handle(new ProcessWebhookDTO(
            gateway: 'fawaterak',
            eventId: $payload['event_id'],
            providerReference: $payload['provider_reference'],
            status: $payload['status'],
            signature: $signature,
            payload: $payload,
        ));
    }
}
