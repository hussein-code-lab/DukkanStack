<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Contracts;

use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;

interface PaymentContract
{
    /**
     * Initiate a payment for a pending order using the specified gateway.
     */
    public function initiatePayment(InitiatePaymentDTO $dto): PaymentDTO;

    /**
     * Retrieve the latest payment snapshot for an order UUID.
     */
    public function findLatestByOrderId(string $orderId): ?PaymentDTO;
}
