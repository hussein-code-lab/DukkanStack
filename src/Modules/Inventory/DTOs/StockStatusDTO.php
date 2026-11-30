<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Inventory\DTOs;

use DukkanStack\Modules\Inventory\Models\StockItem;

final readonly class StockStatusDTO
{
    public bool $inStock;

    public bool $isLowStock;

    public function __construct(
        public string $sku,
        public int $availableQuantity,
        public int $reservedQuantity,
        public int $lowStockThreshold,
    ) {
        $this->inStock = $this->availableQuantity > 0;
        $this->isLowStock = $this->availableQuantity > 0
            && $this->availableQuantity <= $this->lowStockThreshold;
    }

    public static function fromModel(StockItem $stockItem): self
    {
        return new self(
            sku: $stockItem->sku,
            availableQuantity: $stockItem->available_quantity,
            reservedQuantity: $stockItem->reserved_quantity,
            lowStockThreshold: $stockItem->low_stock_threshold,
        );
    }

    public static function untracked(string $sku): self
    {
        return new self(
            sku: $sku,
            availableQuantity: 0,
            reservedQuantity: 0,
            lowStockThreshold: 0,
        );
    }
}
