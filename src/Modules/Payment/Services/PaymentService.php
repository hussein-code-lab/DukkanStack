<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Services;

use DukkanStack\Modules\Payment\Actions\InitiatePaymentAction;
use DukkanStack\Modules\Payment\Contracts\PaymentContract;
use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use DukkanStack\Modules\Payment\Models\Payment;

final readonly class PaymentService implements PaymentContract
{
    public function __construct(
        private InitiatePaymentAction $initiatePaymentAction,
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
}
