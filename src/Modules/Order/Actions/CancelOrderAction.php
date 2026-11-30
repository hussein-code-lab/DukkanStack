<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Actions;

use DukkanStack\Modules\Order\DTOs\CancelOrderDTO;
use DukkanStack\Modules\Order\DTOs\OrderDTO;
use DukkanStack\Modules\Order\Enums\OrderStatus;
use DukkanStack\Modules\Order\Exceptions\OrderAccessDeniedException;
use DukkanStack\Modules\Order\Exceptions\OrderNotFoundException;
use DukkanStack\Modules\Order\Models\Order;

final readonly class CancelOrderAction
{
    public function __construct(
        private TransitionOrderStatusAction $transitionStatus,
    ) {}

    public function handle(CancelOrderDTO $dto): OrderDTO
    {
        $order = Order::query()->whereKey($dto->orderId)->first(['id', 'user_id']);

        if ($order === null) {
            throw new OrderNotFoundException($dto->orderId);
        }

        if ($order->user_id !== null && $order->user_id !== $dto->actorUserId) {
            throw new OrderAccessDeniedException;
        }

        return $this->transitionStatus->handle(
            orderId: $dto->orderId,
            targetStatus: OrderStatus::Cancelled,
            cancellationReason: $dto->reason,
        );
    }
}
