<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\States;

use DukkanStack\Modules\Order\Enums\OrderStatus;

final readonly class PendingOrderState extends OrderState
{
    public function status(): OrderStatus
    {
        return OrderStatus::Pending;
    }

    /**
     * @return list<OrderStatus>
     */
    public function allowedTransitions(): array
    {
        return [
            OrderStatus::Paid,
            OrderStatus::Processing,
            OrderStatus::Cancelled,
        ];
    }
}
