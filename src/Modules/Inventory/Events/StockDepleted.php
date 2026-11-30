<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class StockDepleted implements ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(
        public string $sku,
        public int $reservedQuantity,
        public string $referenceId,
    ) {}
}
