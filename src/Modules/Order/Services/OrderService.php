<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Services;

use DukkanStack\Modules\Order\Actions\PlaceOrderAction;
use DukkanStack\Modules\Order\Actions\TransitionOrderStatusAction;
use DukkanStack\Modules\Order\Contracts\OrderContract;
use DukkanStack\Modules\Order\DTOs\CheckoutDTO;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Models\Order;
use DukkanStack\Modules\Order\States\OrderState;

final readonly class OrderService implements OrderContract
{
    public function __construct(
        private PlaceOrderAction $placeOrderAction,
        private TransitionOrderStatusAction $transitionStatusAction,
    ) {}

    public function placeOrder(CheckoutDTO $dto): OrderDTO
    {
        return $this->placeOrderAction->handle($dto);
    }

    public function findOrderById(string $orderId): ?OrderDTO
    {
        $order = Order::query()
            ->with('items')
            ->whereKey($orderId)
            ->first();

        return $order !== null ? OrderDTO::fromModel($order) : null;
    }

    public function canTransition(OrderStatus $from, OrderStatus $to): bool
    {
        return OrderState::fromStatus($from)->canTransitionTo($to);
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
