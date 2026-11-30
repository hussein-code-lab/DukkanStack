<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

final readonly class CatalogProductData
{
    /**
     * @param  list<CatalogVariantData>  $variants
     */
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public ?string $imageUrl,
        public CatalogCategoryData $category,
        public array $variants,
    ) {}

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     description: string|null,
     *     image_url: string|null,
     *     category: array{id: int, name: string, slug: string, parent_id: int|null, products_count: int},
     *     variants: list<array{
     *         id: int,
     *         sku: string,
     *         name: string,
     *         price_amount: int,
     *         currency: string,
     *         attributes: array<string, mixed>,
     *         stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     *     }>
     * }
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'description' => $this->description,
            'image_url' => $this->imageUrl,
            'category' => $this->category->toArray(),
            'variants' => array_map(
                static fn (CatalogVariantData $variant): array => $variant->toArray(),
                $this->variants,
            ),
        ];
    }

    /**
     * @param  array{
     *     id: int,
     *     name: string,
     *     slug: string,
     *     description: string|null,
     *     image_url?: string|null,
     *     category: array{id: int, name: string, slug: string, parent_id: int|null, products_count?: int},
     *     variants: list<array{
     *         id: int,
     *         sku: string,
     *         name: string,
     *         price_amount: int,
     *         currency: string,
     *         attributes: array<string, mixed>,
     *         stock: array{available_quantity: int, reserved_quantity: int, low_stock_threshold: int}
     *     }>
     * }  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            slug: $data['slug'],
            description: $data['description'],
            imageUrl: $data['image_url'] ?? null,
            category: CatalogCategoryData::fromArray($data['category']),
            variants: array_map(
                static fn (array $variant): CatalogVariantData => CatalogVariantData::fromArray($variant),
                $data['variants'],
            ),
        );
    }
}
