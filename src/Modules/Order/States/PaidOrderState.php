<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\States;

use DukkanStack\Modules\Order\Enums\OrderStatus;

final readonly class PaidOrderState extends OrderState
{
    public function status(): OrderStatus
    {
        return OrderStatus::Paid;
    }

    /**
     * @return list<OrderStatus>
     */
    public function allowedTransitions(): array
    {
        return [
            OrderStatus::Processing,
            OrderStatus::Cancelled,
        ];
    }
}
