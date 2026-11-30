<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\States;

use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Exceptions\InvalidOrderStateTransitionException;

abstract readonly class OrderState
{
    abstract public function status(): OrderStatus;

    /**
     * @return list<OrderStatus>
     */
    abstract public function allowedTransitions(): array;

    public static function fromStatus(OrderStatus $status): self
    {
        return match ($status) {
            OrderStatus::Pending => new PendingOrderState,
            OrderStatus::Paid => new PaidOrderState,
            OrderStatus::Processing => new ProcessingOrderState,
            OrderStatus::Shipped => new ShippedOrderState,
            OrderStatus::Delivered => new DeliveredOrderState,
            OrderStatus::Cancelled => new CancelledOrderState,
        };
    }

    public function canTransitionTo(OrderStatus $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function transitionTo(OrderStatus $target): self
    {
        if (! $this->canTransitionTo($target)) {
            throw new InvalidOrderStateTransitionException($this->status(), $target);
        }

        return self::fromStatus($target);
    }

    public function toPaid(): self
    {
        return $this->transitionTo(OrderStatus::Paid);
    }

    public function toProcessing(): self
    {
        return $this->transitionTo(OrderStatus::Processing);
    }

    public function toShipped(): self
    {
        return $this->transitionTo(OrderStatus::Shipped);
    }

    public function toDelivered(): self
    {
        return $this->transitionTo(OrderStatus::Delivered);
    }

    public function toCancelled(): self
    {
        return $this->transitionTo(OrderStatus::Cancelled);
    }
}
