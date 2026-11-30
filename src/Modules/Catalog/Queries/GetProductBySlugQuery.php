<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Queries;

use DukkanStack\Modules\Catalog\DTOs\CatalogCategoryData;
use DukkanStack\Modules\Catalog\DTOs\CatalogProductData;
use DukkanStack\Modules\Catalog\DTOs\CatalogVariantData;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use DukkanStack\Modules\Inventory\Contracts\InventoryContract;
use DukkanStack\Modules\Inventory\DTOs\StockStatusDTO;

final readonly class GetProductBySlugQuery
{
    public function __construct(
        private InventoryContract $inventory,
        private CatalogCacheManager $cacheManager,
    ) {}

    public function execute(string $slug): ?CatalogProductData
    {
        $cached = $this->cacheManager->remember(
            key: "products:slug:{$slug}",
            callback: fn (): ?array => $this->queryBySlug($slug)?->toArray(),
            extraTags: ["catalog:product:{$slug}"],
        );

        return $cached !== null
            ? CatalogProductData::fromArray($cached)
            : null;
    }

    private function queryBySlug(string $slug): ?CatalogProductData
    {
        $product = Product::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'category',
                'variants' => static fn ($query) => $query->orderBy('price_amount')->orderBy('id'),
            ])
            ->first();

        if ($product === null || $product->category === null) {
            return null;
        }

        $skus = [];
        foreach ($product->variants as $variant) {
            $skus[] = $variant->sku;
        }

        $stockStatuses = $this->inventory->getStockStatuses($skus);

        $mappedVariants = [];
        foreach ($product->variants as $variant) {
            $mappedVariants[] = new CatalogVariantData(
                id: $variant->id,
                sku: $variant->sku,
                name: $variant->name,
                price: $variant->price(),
                attributes: $variant->variantAttributes(),
                stock: $stockStatuses[$variant->sku] ?? StockStatusDTO::untracked($variant->sku),
            );
        }

        return new CatalogProductData(
            id: $product->id,
            name: $product->name,
            slug: $product->slug,
            description: $product->description,
            imageUrl: $product->image_url,
            category: new CatalogCategoryData(
                id: $product->category->id,
                name: $product->category->name,
                slug: $product->category->slug,
                parentId: $product->category->parent_id,
            ),
            variants: $mappedVariants,
        );
    }
}
