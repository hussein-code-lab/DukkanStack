<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Actions;

use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use DukkanStack\Modules\Payment\DTOs\ProcessWebhookDTO;
use DukkanStack\Modules\Payment\DTOs\WebhookResultDTO;
use DukkanStack\Modules\Payment\Enums\PaymentStatus;
use DukkanStack\Modules\Payment\Events\PaymentFailed;
use DukkanStack\Modules\Payment\Events\PaymentSucceeded;
use DukkanStack\Modules\Payment\Exceptions\InvalidWebhookSignatureException;
use DukkanStack\Modules\Payment\Exceptions\PaymentNotAllowedException;
use DukkanStack\Modules\Payment\Exceptions\PaymentNotFoundException;
use DukkanStack\Modules\Payment\Factories\PaymentGatewayFactory;
use DukkanStack\Modules\Payment\Models\Payment;
use DukkanStack\Modules\Payment\Models\PaymentWebhookLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final readonly class ProcessPaymentWebhookAction
{
    public function __construct(
        private PaymentGatewayFactory $gatewayFactory,
        private OrderContract $orders,
    ) {}

    public function handle(ProcessWebhookDTO $dto): WebhookResultDTO
    {
        $strategy = $this->gatewayFactory->make($dto->gateway);

        if (! $strategy->verifyWebhookSignature($dto->payload, $dto->signature)) {
            throw new InvalidWebhookSignatureException($strategy->identifier());
        }

        return DB::transaction(function () use ($dto, $strategy): WebhookResultDTO {
            $existingLog = PaymentWebhookLog::query()
                ->where('event_id', $dto->eventId)
                ->lockForUpdate()
                ->first();

            if ($existingLog !== null) {
                $existingPayment = Payment::query()
                    ->where('provider_reference', $dto->providerReference)
                    ->first();

                return new WebhookResultDTO(
                    eventId: $dto->eventId,
                    gateway: $strategy->identifier(),
                    duplicate: true,
                    payment: $existingPayment !== null
                        ? PaymentDTO::fromModel($existingPayment, idempotentReplay: true)
                        : null,
                );
            }

            $payment = Payment::query()
                ->where('provider_reference', $dto->providerReference)
                ->lockForUpdate()
                ->first();

            if ($payment === null) {
                throw new PaymentNotFoundException($dto->providerReference);
            }

            PaymentWebhookLog::query()->create([
                'gateway' => $strategy->identifier(),
                'event_id' => $dto->eventId,
                'payload' => $dto->payload,
                'processed_at' => Carbon::now(),
            ]);

            if ($payment->status === PaymentStatus::Paid) {
                return new WebhookResultDTO(
                    eventId: $dto->eventId,
                    gateway: $strategy->identifier(),
                    duplicate: true,
                    payment: PaymentDTO::fromModel($payment, idempotentReplay: true),
                );
            }

            $normalizedStatus = strtolower(trim($dto->status));

            if ($normalizedStatus === PaymentStatus::Paid->value) {
                $payment->status = PaymentStatus::Paid;
                $payment->paid_at = Carbon::now();
                $payment->save();

                $this->orders->markOrderAsPaid($payment->order_id, (string) $payment->provider_reference);

                $paymentDTO = PaymentDTO::fromModel($payment);
                PaymentSucceeded::dispatch($paymentDTO);
            } elseif ($normalizedStatus === PaymentStatus::Failed->value) {
                $payment->status = PaymentStatus::Failed;
                $payment->save();

                $paymentDTO = PaymentDTO::fromModel($payment);
                PaymentFailed::dispatch($paymentDTO);
            } elseif ($normalizedStatus === PaymentStatus::Refunded->value) {
                $payment->status = PaymentStatus::Refunded;
                $payment->save();

                $paymentDTO = PaymentDTO::fromModel($payment);
            } else {
                throw new PaymentNotAllowedException(sprintf('Unsupported webhook payment status [%s].', $dto->status));
            }

            return new WebhookResultDTO(
                eventId: $dto->eventId,
                gateway: $strategy->identifier(),
                duplicate: false,
                payment: $paymentDTO,
            );
        });
    }
}
