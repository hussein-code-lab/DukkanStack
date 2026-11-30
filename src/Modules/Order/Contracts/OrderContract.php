<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Contracts;

use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;

interface OrderContract
{
    /**
     * Retrieve an immutable order snapshot by order UUID.
     */
    public function findOrderById(string $orderId): ?OrderDTO;

    /**
     * Mark a pending order as paid, recording the payment reference and fulfilling reserved stock.
     */
    public function markOrderAsPaid(string $orderId, string $paymentReference): OrderDTO;

    /**
     * Mark a pending Cash-on-Delivery order as Processing and fulfill its reserved stock.
     */
    public function markOrderProcessingForCod(string $orderId, string $paymentReference): OrderDTO;

    /**
     * Cancel an eligible order and release or replenish its inventory.
     */
    public function cancelOrder(string $orderId, string $reason): OrderDTO;

    /**
     * Transition an order to a target lifecycle status (e.g. Processing, Shipped, Delivered).
     */
    public function transitionStatus(string $orderId, OrderStatus $targetStatus): OrderDTO;
}
