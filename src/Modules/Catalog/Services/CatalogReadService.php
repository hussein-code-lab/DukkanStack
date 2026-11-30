<?php

declare(strict_types=1);

namespace DukkanStack\Modules\Catalog\Services;

use DukkanStack\Modules\Catalog\Contracts\CatalogReadContract;
use DukkanStack\Modules\Catalog\DTOs\CatalogCategoryData;
use DukkanStack\Modules\Catalog\DTOs\CatalogMetricsDTO;
use DukkanStack\Modules\Catalog\DTOs\ProductVariantDTO;
use DukkanStack\Modules\Catalog\Models\Category;
use DukkanStack\Modules\Catalog\Models\Product;
use DukkanStack\Modules\Catalog\Models\ProductVariant;
use DukkanStack\Modules\Catalog\Support\CatalogCacheManager;
use Illuminate\Database\Eloquent\Builder;

final readonly class CatalogReadService implements CatalogReadContract
{
    public function __construct(
        private CatalogCacheManager $cacheManager,
    ) {}

    /**
     * @return list<CatalogCategoryData>
     */
    public function getCategories(): array
    {
        $cached = $this->cacheManager->remember(
            key: 'categories:all',
            callback: static function (): array {
                $categories = Category::query()
                    ->withCount([
                        'products' => static fn (Builder $query): Builder => $query->where('is_active', true),
                    ])
                    ->orderByRaw('CASE WHEN parent_id IS NULL THEN 0 ELSE 1 END')
                    ->orderBy('name')
                    ->get();

                /** @var array<int, int> $directCounts */
                $directCounts = [];
                /** @var array<int, int> $childRollupCounts */
                $childRollupCounts = [];

                foreach ($categories as $category) {
                    $count = (int) ($category->products_count ?? 0);
                    $directCounts[$category->id] = $count;

                    if ($category->parent_id !== null) {
                        $childRollupCounts[$category->parent_id] = ($childRollupCounts[$category->parent_id] ?? 0) + $count;
                    }
                }

                $rows = [];
                foreach ($categories as $category) {
                    $totalProducts = ($directCounts[$category->id] ?? 0) + ($childRollupCounts[$category->id] ?? 0);

                    $rows[] = (new CatalogCategoryData(
                        id: $category->id,
                        name: $category->name,
                        slug: $category->slug,
                        parentId: $category->parent_id,
                        productsCount: $totalProducts,
                    ))->toArray();
                }

                return $rows;
            },
        );

        return array_map(
            static fn (array $row): CatalogCategoryData => CatalogCategoryData::fromArray($row),
            $cached,
        );
    }

    public function findVariantBySku(string $sku): ?ProductVariantDTO
    {
        $variant = ProductVariant::query()
            ->with('product')
            ->where('sku', $sku)
            ->first();

        if ($variant === null || $variant->product === null) {
            return null;
        }

        return $this->mapVariantToDTO($variant, $variant->product);
    }

    /**
     * @param  list<string>  $skus
     * @return array<string, ProductVariantDTO>
     */
    public function getVariantsBySkus(array $skus): array
    {
        if ($skus === []) {
            return [];
        }

        $uniqueSkus = array_values(array_unique($skus));

        $variants = ProductVariant::query()
            ->with('product')
            ->whereIn('sku', $uniqueSkus)
            ->get();

        $results = [];

        foreach ($variants as $variant) {
            if ($variant->product !== null) {
                $results[$variant->sku] = $this->mapVariantToDTO($variant, $variant->product);
            }
        }

        return $results;
    }

    public function getCatalogMetrics(): CatalogMetricsDTO
    {
        return new CatalogMetricsDTO(
            activeProductsCount: Product::query()->where('is_active', true)->count(),
            categoriesCount: Category::query()->count(),
            variantsCount: ProductVariant::query()->count(),
        );
    }

    private function mapVariantToDTO(ProductVariant $variant, Product $product): ProductVariantDTO
    {
        return new ProductVariantDTO(
            id: $variant->id,
            productId: $product->id,
            sku: $variant->sku,
            productName: $product->name,
            productSlug: $product->slug,
            variantName: $variant->name,
            price: $variant->price(),
            isProductActive: $product->is_active,
            attributes: $variant->variantAttributes(),
            productImageUrl: $product->image_url,
        );
    }
}
