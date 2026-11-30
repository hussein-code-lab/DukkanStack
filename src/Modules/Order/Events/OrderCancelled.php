<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Order\Events;

use DukkanStack\Modules\Order\DTOs\OrderDTO;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class OrderCancelled implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public OrderDTO $order,
        public string $reason,
    ) {}
}
