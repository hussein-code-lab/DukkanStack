<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

use DukkanStack\Shared\ValueObjects\Money;

final readonly class ProductVariantDTO
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(
        public int $id,
        public int $productId,
        public string $sku,
        public string $productName,
        public string $productSlug,
        public string $variantName,
        public Money $price,
        public bool $isProductActive,
        public array $attributes = [],
        public ?string $productImageUrl = null,
    ) {}
}
