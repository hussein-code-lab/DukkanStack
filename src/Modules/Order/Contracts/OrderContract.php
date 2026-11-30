<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Contracts;

use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Order\DTOs\CustomerOrderStatsDTO;
use DukkanStack\Modules\Order\DTOs\OrderDashboardMetricsDTO;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\DTOs\PaginatedOrdersDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;

interface OrderContract
{
    /**
     * Orchestrate atomic checkout for a cart into a new Pending order.
     */
    public function placeOrder(CheckoutDTO $dto): OrderDTO;

    /**
     * Retrieve an immutable order snapshot by order UUID.
     */
    public function findOrderById(string $orderId): ?OrderDTO;

    /**
     * Retrieve an immutable order snapshot by either its UUID or its Order Number (e.g. ORD-2026-XXXX).
     */
    public function findOrderByReference(string $reference): ?OrderDTO;

    /**
     * Retrieve paginated orders belonging to an authenticated customer (newest first).
     */
    public function getOrdersForUser(int|string $userId, int $perPage = 10, int $page = 1): PaginatedOrdersDTO;

    /**
     * Retrieve aggregate order counts and confirmed spending for a customer account.
     */
    public function getCustomerOrderStats(int|string $userId): CustomerOrderStatsDTO;

    /**
     * Retrieve executive order KPIs, status distribution, and daily trend points.
     */
    public function getOrderDashboardMetrics(int $trendDays = 7): OrderDashboardMetricsDTO;

    /**
     * Determine whether an order in $from status is permitted to transition to $to status.
     */
    public function canTransition(OrderStatus $from, OrderStatus $to): bool;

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
