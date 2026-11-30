<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\Pipelines;

use DukkanStack\Modules\Catalog\DTOs\ProductVariantDTO;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;

final readonly class CartItemPricingInput
{
    public function __construct(
        public string $sku,
        public int $quantity,
        public ProductVariantDTO $variant,
        public StockStatusDTO $stock,
    ) {}
}
