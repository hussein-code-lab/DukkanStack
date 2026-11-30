<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

final readonly class ProductFilterDTO
{
    public function __construct(
        public ?string $categorySlug = null,
        public ?int $minPrice = null,
        public ?int $maxPrice = null,
        public ?string $search = null,
        public ?bool $inStock = null,
        public int $perPage = 15,
        public int $page = 1,
    ) {}

    public function cacheKeySignature(): string
    {
        return sha1((string) json_encode([
            'category_slug' => $this->categorySlug,
            'min_price' => $this->minPrice,
            'max_price' => $this->maxPrice,
            'search' => $this->search,
            'in_stock' => $this->inStock,
            'per_page' => $this->perPage,
            'page' => $this->page,
        ]));
    }
}
