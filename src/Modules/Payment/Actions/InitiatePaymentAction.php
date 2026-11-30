<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Actions;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Exceptions\OrderAccessDeniedException;
use DukkanStack\Modules\Order\Exceptions\OrderNotFoundException;
use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentRequestDTO;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Modules\Payment\Exceptions\PaymentNotAllowedException;
use DukkanStack\Modules\Payment\Factories\PaymentGatewayFactory;
use DukkanStack\Modules\Payment\Models\Payment;
use Illuminate\Support\Facades\DB;

final readonly class InitiatePaymentAction
{
    public function __construct(
        private OrderContract $orders,
        private PaymentGatewayFactory $gatewayFactory,
    ) {}

    public function handle(InitiatePaymentDTO $dto): PaymentDTO
    {
        $strategy = $this->gatewayFactory->make($dto->gateway);
        $normalizedIdempotencyKey = $dto->idempotencyKey !== null && trim($dto->idempotencyKey) !== ''
            ? trim($dto->idempotencyKey)
            : null;

        return DB::transaction(function () use ($dto, $strategy, $normalizedIdempotencyKey): PaymentDTO {
            if ($normalizedIdempotencyKey !== null) {
                $existingPayment = Payment::query()
                    ->where('idempotency_key', $normalizedIdempotencyKey)
                    ->lockForUpdate()
                    ->first();

                if ($existingPayment !== null) {
                    if ($existingPayment->order_id !== $dto->orderId) {
                        throw new PaymentNotAllowedException('Idempotency key is already bound to a different order.');
                    }

                    return PaymentDTO::fromModel($existingPayment, idempotentReplay: true);
                }
            }

            $order = $this->orders->findOrderById($dto->orderId);

            if ($order === null) {
                throw new OrderNotFoundException($dto->orderId);
            }

            if ($dto->enforceOwnership && $order->userId !== null && $order->userId !== $dto->actorUserId) {
                throw new OrderAccessDeniedException;
            }

            if ($order->status !== OrderStatus::Pending) {
                throw new PaymentNotAllowedException(sprintf(
                    'Cannot initiate payment for order [%s] in [%s] status.',
                    $order->orderNumber,
                    $order->status->value,
                ));
            }

            $initiation = $strategy->initiatePayment(new PaymentRequestDTO(
                orderId: $order->id,
                orderNumber: $order->orderNumber,
                amount: $order->total,
                customerEmail: $order->customerEmail,
                customerPhone: $order->customerPhone,
            ));

            $payment = Payment::query()->create([
                'order_id' => $order->id,
                'order_number' => $order->orderNumber,
                'gateway' => $initiation->gateway,
                'status' => PaymentStatus::Pending,
                'amount' => $order->total->amount,
                'currency' => $order->total->currency,
                'provider_reference' => $initiation->providerReference,
                'idempotency_key' => $normalizedIdempotencyKey,
                'metadata' => $initiation->metadata,
            ]);

            if ($initiation->markOrderReadyForProcessing) {
                $this->orders->markOrderProcessingForCod($order->id, $initiation->providerReference);
            }

            return PaymentDTO::fromModel($payment);
        });
    }
}
