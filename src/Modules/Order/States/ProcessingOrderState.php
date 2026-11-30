<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\States;

use DukkanStack\Modules\Order\Enums\OrderStatus;

final readonly class ProcessingOrderState extends OrderState
{
    public function status(): OrderStatus
    {
        return OrderStatus::Processing;
    }

    /**
     * @return list<OrderStatus>
     */
    public function allowedTransitions(): array
    {
        return [
            OrderStatus::Shipped,
        ];
    }
}
