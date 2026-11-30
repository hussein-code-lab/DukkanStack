<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Services;

use DukkanStack\Modules\Order\Actions\TransitionOrderStatusAction;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;

final readonly class OrderService implements OrderContract
{
    public function __construct(
        private TransitionOrderStatusAction $transitionStatusAction,
    ) {}

    public function findOrderById(string $orderId): ?OrderDTO
    {
        $order = Order::query()
            ->with('items')
            ->whereKey($orderId)
            ->first();

        return $order !== null ? OrderDTO::fromModel($order) : null;
    }

    public function markOrderAsPaid(string $orderId, string $paymentReference): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Paid,
            paymentReference: $paymentReference,
        );
    }

    public function markOrderProcessingForCod(string $orderId, string $paymentReference): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Processing,
            paymentReference: $paymentReference,
        );
    }

    public function cancelOrder(string $orderId, string $reason): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: OrderStatus::Cancelled,
            cancellationReason: $reason,
        );
    }

    public function transitionStatus(string $orderId, OrderStatus $targetStatus): OrderDTO
    {
        return $this->transitionStatusAction->handle(
            orderId: $orderId,
            targetStatus: $targetStatus,
        );
    }
}
