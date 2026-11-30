<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Payment\Contracts;

use DukkanStack\Modules\Payment\DTOs\InitiatePaymentDTO;
use DukkanStack\Modules\Payment\DTOs\PaymentDTO;
use DukkanStack\Modules\Payment\DTOs\WebhookResultDTO;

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

    /**
     * Retrieve the latest payment snapshots indexed by order UUID in a single batch query.
     *
     * @param  list<string>  $orderIds
     * @return array<string, PaymentDTO>
     */
    public function getLatestByOrderIds(array $orderIds): array;

    /**
     * Construct and process a real HMAC-SHA256 signed Fawaterak paid webhook for demo checkout verification.
     */
    public function simulateFawaterakWebhookPayment(string $orderId): WebhookResultDTO;
}
