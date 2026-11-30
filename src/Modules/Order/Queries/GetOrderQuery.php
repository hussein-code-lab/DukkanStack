<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Queries;

use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Exceptions\OrderAccessDeniedException;
use DukkanStack\Modules\Order\Exceptions\OrderNotFoundException;
use DukkanStack\Modules\Order\Models\Order;

final readonly class GetOrderQuery
{
    public function execute(string $orderId, ?int $actorUserId = null, bool $enforceOwnership = false): OrderDTO
    {
        $order = Order::query()
            ->with('items')
            ->whereKey($orderId)
            ->first();

        if ($order === null) {
            throw new OrderNotFoundException($orderId);
        }

        if ($enforceOwnership && $order->user_id !== null && $order->user_id !== $actorUserId) {
            throw new OrderAccessDeniedException;
        }

        return OrderDTO::fromModel($order);
    }
}
