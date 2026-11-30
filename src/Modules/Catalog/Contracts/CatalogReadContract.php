<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Contracts;

use DukkanStack\Modules\Catalog\DTOs\ProductVariantDTO;

interface CatalogReadContract
{
    /**
     * Find a single active or inactive product variant by SKU.
     */
    public function findVariantBySku(string $sku): ?ProductVariantDTO;

    /**
     * Retrieve multiple product variants indexed by SKU in a single query.
     *
     * @param  list<string>  $skus
     * @return array<string, ProductVariantDTO>
     */
    public function getVariantsBySkus(array $skus): array;
}
