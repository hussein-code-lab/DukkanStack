<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

final readonly class CatalogMetricsDTO
{
    public function __construct(
        public int $activeProductsCount,
        public int $categoriesCount,
        public int $variantsCount,
    ) {}
}
