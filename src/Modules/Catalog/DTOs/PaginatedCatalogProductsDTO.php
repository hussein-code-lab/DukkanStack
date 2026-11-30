<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

final readonly class PaginatedCatalogProductsDTO
{
    /**
     * @param  list<CatalogProductData>  $items
     */
    public function __construct(
        public array $items,
        public int $total,
        public int $perPage,
        public int $currentPage,
        public int $lastPage,
    ) {}

    /**
     * @return array{
     *     items: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         description: string|null,
     *         image_url: string|null,
     *         category: array{id: int, name: string, slug: string, parent_id: int|null, products_count: int},
     *         variants: list<array{
     *             id: int,
     *             sku: string,
     *             name: string,
     *             price_amount: int,
     *             currency: string,
     *             attributes: array<string, mixed>,
     *             stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     *         }>
     *     }>,
     *     total: int,
     *     per_page: int,
     *     current_page: int,
     *     last_page: int
     * }
     */
    public function toArray(): array
    {
        return [
            'items' => array_map(
                static fn (CatalogProductData $product): array => $product->toArray(),
                $this->items,
            ),
            'total' => $this->total,
            'per_page' => $this->perPage,
            'current_page' => $this->currentPage,
            'last_page' => $this->lastPage,
        ];
    }

    /**
     * @param  array{
     *     items: list<array{
     *         id: int,
     *         name: string,
     *         slug: string,
     *         description: string|null,
     *         image_url?: string|null,
     *         category: array{id: int, name: string, slug: string, parent_id: int|null, products_count?: int},
     *         variants: list<array{
     *             id: int,
     *             sku: string,
     *             name: string,
     *             price_amount: int,
     *             currency: string,
     *             attributes: array<string, mixed>,
     *             stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     *         }>
     *     }>,
     *     total: int,
     *     per_page: int,
     *     current_page: int,
     *     last_page: int
     * }  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            items: array_map(
                static fn (array $item): CatalogProductData => CatalogProductData::fromArray($item),
                $data['items'],
            ),
            total: $data['total'],
            perPage: $data['per_page'],
            currentPage: $data['current_page'],
            lastPage: $data['last_page'],
        );
    }
}
