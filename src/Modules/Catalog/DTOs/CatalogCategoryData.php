<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\DTOs;

final readonly class CatalogCategoryData
{
    public function __construct(
        public int $id,
        public string $name,
        public string $slug,
        public ?int $parentId,
        public int $productsCount = 0,
    ) {}

    /**
     * @return array{id: int, name: string, slug: string, parent_id: int|null, products_count: int}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'parent_id' => $this->parentId,
            'products_count' => $this->productsCount,
        ];
    }

    /**
     * @param  array{id: int, name: string, slug: string, parent_id: int|null, products_count?: int}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: $data['id'],
            name: $data['name'],
            slug: $data['slug'],
            parentId: $data['parent_id'],
            productsCount: $data['products_count'] ?? 0,
        );
    }
}
