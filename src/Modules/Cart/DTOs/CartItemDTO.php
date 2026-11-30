<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Cart\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class CartItemDTO
{
    public function __construct(
        public string $sku,
        public int $productId,
        public string $productName,
        public string $productSlug,
        public string $variantName,
        public int $quantity,
        public Money $unitPrice,
        public Money $lineTotal,
        public bool $inStock,
        public int $availableQuantity,
        public ?string $productImageUrl = null,
    ) {}
}
