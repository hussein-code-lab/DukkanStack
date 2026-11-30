<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class LowStockReached implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $sku,
        public int $availableQuantity,
        public int $threshold,
        public string $referenceId,
    ) {}
}
